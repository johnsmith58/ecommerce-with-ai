<?php

namespace Tests\Feature;

use App\Ai\Agents\AdminAssistant;
use App\Ai\Tools\Categories;
use App\Ai\Tools\Products;
use App\Ai\Tools\Purchases;
use App\Ai\Tools\Users;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class AdminChatTest extends TestCase
{
    use RefreshDatabase;

    private function owner(User $user): User
    {
        config(['product-images.enabled' => true, 'product-images.owner' => $user->id]);

        return $user;
    }

    public function test_codex_uses_live_report_and_owner_login(): void
    {
        $owner = $this->owner(User::factory()->create(['is_admin' => true]));
        $this->actingAs(User::factory()->create(['is_admin' => true]))->getJson('/dashboard/chat')->assertForbidden();
        Invoice::factory()->create(['total_cents' => 4321]);
        $login = Process::result(errorOutput: 'Logged in using ChatGPT');
        $event = fn ($text) => Process::result(output: json_encode(['type' => 'item.completed', 'item' => ['type' => 'agent_message', 'text' => $text]]));
        $plan = json_encode(['calls' => [['report' => 'Purchases', 'mode' => 'summary']], 'reply' => '']);
        Process::fake(['*' => Process::sequence()->push($login)->push($event($plan))->push($login)->push($event('Net sales are 43.21'))]);
        $id = $this->actingAs($owner)->getJson('/dashboard/chat')->assertOk()->json('chat.threadId');
        $this->postJson('/converse/assistant/web', ['threadId' => $id, 'messages' => [['id' => 'sales', 'role' => 'user', 'content' => 'Net sales?']]])->assertSuccessful();
        $this->getJson('/dashboard/chat')->assertSee('Net sales are 43.21');
        Process::assertRan(fn ($process) => str_contains((string) $process->input, '43.21'));
    }

    public function test_chat_requires_verified_admin(): void
    {
        $this->getJson('/dashboard/chat')->assertUnauthorized();
        foreach ([User::factory()->create(), User::factory()->unverified()->create(['is_admin' => true])] as $user) {
            $this->actingAs($user)->getJson('/dashboard/chat')->assertForbidden();
            $this->postJson('/converse/assistant/web')->assertForbidden();
            $this->getJson('/converse/assistant/web/abc/stream')->assertForbidden();
            $this->postJson('/converse/assistant/web/abc/runs/abc/cancel')->assertForbidden();
        }
    }

    public function test_private_history(): void
    {
        AdminAssistant::fake(['Private reply', 'Second answer', 'Other account reply']);
        $first = User::factory()->create(['is_admin' => true]);
        $second = User::factory()->create(['is_admin' => true]);
        $id = $this->actingAs($this->owner($first))->getJson('/dashboard/chat')->assertOk()->json('chat.threadId');
        $this->postJson('/converse/assistant/web', ['threadId' => $id, 'messages' => [['id' => 'first', 'role' => 'user', 'content' => 'My secret question']]])->assertSuccessful();
        $this->getJson('/dashboard/chat')->assertJsonPath('chat.threadId', $id)->assertSee('Private reply')->assertJsonCount(1, 'history');
        $this->postJson('/converse/assistant/web', ['threadId' => $id, 'messages' => [['id' => 'next', 'role' => 'user', 'content' => 'What about yesterday?']]])->assertSuccessful();
        $this->getJson('/dashboard/chat')->assertSee('Private reply')->assertSee('Second answer')->assertJsonCount(1, 'history');
        $this->getJson('/dashboard/chat?new=1')->assertJsonCount(0, 'chat.messages')->assertJsonCount(1, 'history');
        $this->actingAs($this->owner($second))->getJson('/dashboard/chat')->assertJsonCount(0, 'history')->assertDontSee('Private reply');
        $this->getJson('/dashboard/chat?thread='.$id)->assertNotFound();
        $stream = $this->getJson('/converse/assistant/web/'.$id.'/stream?follow=0')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Private reply', $stream);
        $this->assertStringNotContainsString('My secret question', $stream);
        $this->postJson('/converse/assistant/web', ['threadId' => $id, 'messages' => [['id' => 'other', 'role' => 'user', 'content' => 'Other account question']]])->assertSuccessful();
        $this->getJson('/dashboard/chat')->assertSee('Other account reply')->assertDontSee('Private reply');
        $this->actingAs($this->owner($first))->getJson('/dashboard/chat?thread='.$id)->assertSee('Private reply')->assertDontSee('Other account question');
    }

    public function test_failed_provider_does_not_expose_internal_errors(): void
    {
        AdminAssistant::fake(fn () => throw new \RuntimeException('Sensitive provider details'));
        $this->actingAs($this->owner(User::factory()->create(['is_admin' => true])));
        $id = $this->getJson('/dashboard/chat')->json('chat.threadId');
        $this->postJson('/converse/assistant/web', ['threadId' => $id, 'messages' => [['id' => 'failed', 'role' => 'user', 'content' => 'Sales today?']]])->assertSuccessful();
        $stream = $this->getJson('/converse/assistant/web/'.$id.'/stream?follow=0')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Sensitive provider details', $stream);
        $this->assertStringContainsString('RUN_ERROR', $stream);
    }

    public function test_tools_read_live_data(): void
    {
        $invoice = Invoice::factory()->create(['total_cents' => 1200, 'purchased_at' => now()]);
        $product = Product::forceCreate(['name' => 'Tea', 'stock_quantity' => 4, 'description' => '', 'price' => 6, 'images' => []]);
        $category = Category::create(['name' => 'Drinks', 'description' => '']);
        $product->categories()->attach($category);
        $invoice->items()->create(['product_id' => $product->id, 'product_name' => 'Tea', 'unit_price' => 6, 'quantity' => 2]);
        $report = fn ($tool, $mode, $extra = []) => json_decode($tool->handle(new Request(['mode' => $mode, ...$extra])), true)['result'];
        $this->assertSame('12.00', $report(new Purchases, 'summary')['net_sales']);
        $invoice->update(['total_cents' => 1000]);
        $this->assertSame('10.00', $report(new Purchases, 'summary')['net_sales']);
        $this->assertSame(0, $report(new Purchases, 'summary', ['from' => now()->addDay()->toDateString()])['count']);
        $this->assertSame(1, $report(new Products, 'inventory', ['below' => 5])['count']);
        $this->assertEquals(2, $report(new Products, 'best_sellers')['products'][0]['units']);
        $this->assertEquals(12, $report(new Categories, 'gross_sales')['categories'][0]['gross_sales']);
        $this->assertSame(1, $report(new Users, 'summary')['verified']);
        $this->assertArrayNotHasKey('email', $report(new Users, 'accounts')['accounts'][0]);
    }
}
