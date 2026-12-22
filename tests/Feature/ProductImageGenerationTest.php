<?php

namespace Tests\Feature;

use App\Jobs\GenerateProductImageJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImageGeneration;
use App\Models\User;
use App\Strategies\AI\ImageGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductImageGenerationTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/dashboard/products/images/';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Process::preventStrayProcesses();
        $this->owner = User::factory()->create(['is_admin' => true]);
        config(['product-images.enabled' => true, 'product-images.owner' => $this->owner->id]);
        $this->actingAs($this->owner);
    }

    public function test_local_owner_only_and_prompt_required(): void
    {
        $this->postJson(self::BASE.'generate', [])->assertUnprocessable();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->postJson(self::BASE.'generate', ['prompt' => 'cat'])->assertForbidden();
        config(['product-images.enabled' => false]);
        $this->actingAs($this->owner)->postJson(self::BASE.'generate', ['prompt' => 'cat'])->assertForbidden();
    }

    public function test_queue_limit_and_cancel_before_start(): void
    {
        Queue::fake();
        $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Blue mug'])->assertAccepted()->json('id');
        Queue::assertPushedOn('product-images', GenerateProductImageJob::class);
        $this->postJson(self::BASE.'generate', ['prompt' => 'Cup'])->assertConflict();
        $this->deleteJson(self::BASE.$id)->assertNoContent();
        $this->getJson(self::BASE.$id)->assertNotFound();
    }

    public function test_private_preview_and_product_upload(): void
    {
        $this->mock(ImageGenerator::class)->shouldReceive('generate')->once()->withArgs(fn ($text) => str_contains($text, 'Blue mug'))->andReturn(UploadedFile::fake()->image('mug.png', 64, 64)->get());
        $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Blue mug'])->assertAccepted()->json('id');
        $this->getJson(self::BASE.$id)->assertJsonPath('status', 'completed')->assertJsonMissingPath('path');
        $url = self::BASE.$id.'/preview';
        $this->actingAs(User::factory()->create(['is_admin' => true]))->getJson($url)->assertForbidden();
        $response = $this->actingAs($this->owner)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $image = UploadedFile::fake()->createWithContent('generated.jpg', $response->streamedContent());
        $this->deleteJson(self::BASE.$id)->assertNoContent();
        Storage::disk('local')->assertMissing('generated-products/'.$id.'.jpg');
        $this->post('/dashboard/products', ['name' => 'Mug', 'category_ids' => [Category::create(['name' => 'Kitchen'])->id], 'description' => 'Blue', 'price' => '12', 'stock_quantity' => 1, 'images' => [UploadedFile::fake()->image('other.png'), $image], 'cover_index' => 1])->assertSessionHasNoErrors();
        $product = Product::sole();
        $this->assertSame($image->get(), Storage::disk('public')->get($product->images[0]));
    }

    public function test_expired_images_are_unavailable_and_purged(): void
    {
        $item = ProductImageGeneration::create(['user_id' => $this->owner->id, 'status' => 'completed', 'expires_at' => now()->subMinute()]);
        Storage::disk('local')->put('generated-products/'.$item->id.'.jpg', 'old');
        $this->getJson(self::BASE.$item->id.'/preview')->assertNotFound();
        $this->travelTo(now()->startOfHour()->addHour());
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertModelMissing($item);
        Storage::disk('local')->assertMissing('generated-products/'.$item->id.'.jpg');
    }

    public function test_invalid_image_fails_safely(): void
    {
        $this->mock(ImageGenerator::class)->shouldReceive('generate')->once()->andReturn('not an image');
        $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Mug'])->json('id');
        $this->getJson(self::BASE.$id)->assertJsonPath('status', 'failed');
        $this->getJson(self::BASE.$id.'/preview')->assertNotFound();
    }

    public function test_api_key_login_is_rejected_without_generation(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'Logged in using an API key')]);
        $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Mug'])->json('id');
        $this->getJson(self::BASE.$id)->assertJsonPath('status', 'failed')->assertJsonPath('error', 'Sign in to Codex with ChatGPT on the worker Mac and check CODEX_BINARY.');
        Process::assertRanTimes(fn () => true, 1);
    }

    public function test_codex_output_uses_the_current_thread_directory(): void
    {
        $home = getenv('HOME');
        $temp = sys_get_temp_dir().'/mock-codex-'.Str::uuid();
        $thread = (string) Str::uuid();
        $folder = $temp.'/.codex/generated_images/'.$thread;
        mkdir($folder, 0700, true);
        file_put_contents($folder.'/exec-image.png', UploadedFile::fake()->image('image.png')->get());
        Process::fake(['*' => Process::sequence()->push(Process::result(errorOutput: 'Logged in using ChatGPT'))->push(Process::result(output: json_encode(['type' => 'thread.started', 'thread_id' => $thread])))]);
        try {
            putenv('HOME='.$temp);
            $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Ceramic mug'])->assertAccepted()->json('id');
            $this->getJson(self::BASE.$id)->assertJsonPath('status', 'completed');
            $this->assertFileDoesNotExist($folder.'/exec-image.png');
        } finally {
            putenv('HOME='.$home);
            File::deleteDirectory($temp);
        }
    }

    public function test_quota_does_not_retry(): void
    {
        Process::fake(['*' => Process::sequence()->push(Process::result(errorOutput: 'Logged in using ChatGPT'))->push(Process::result(errorOutput: 'usage limit reached', exitCode: 1))]);
        $id = $this->postJson(self::BASE.'generate', ['prompt' => 'Mug'])->json('id');
        $this->getJson(self::BASE.$id)->assertJsonPath('error', 'Codex usage limit reached. Wait for your allowance to reset.');
        Process::assertRanTimes(fn () => true, 2);
    }
}
