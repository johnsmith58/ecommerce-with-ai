<?php

namespace Tests\Feature;

use App\Actions\Admin\Purchases\CalculateInvoiceTotals;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPurchasesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/dashboard/purchases';

    private function invoice(User $user, string $date = '2026-12-01 19:00:00'): Invoice
    {
        $items = [['product_name' => 'Coffee', 'quantity' => 2, 'unit_price' => '10.00'], ['product_name' => 'Mug', 'quantity' => 1, 'unit_price' => '5.05']];
        $invoice = Invoice::factory()->create(['user_id' => $user->id, 'customer_name' => $user->name, 'customer_email' => $user->email, 'purchased_at' => $date] + app(CalculateInvoiceTotals::class)->execute($items, 'percentage', '10'));
        $invoice->items()->createMany($items);

        return $invoice;
    }

    public function test_only_verified_admins_can_view_invoices_and_no_write_routes_exist(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(self::URL)->assertForbidden();
        $this->actingAs(User::factory()->unverified()->create(['is_admin' => true]))->get(self::URL)->assertRedirect(route('verification.notice'));
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(self::URL)->assertInertia(fn (Assert $page) => $page->component('dashboard/purchases/index')->where('filters.sort', 'newest')->has('invoices.data', 0)->where('summary.spent', '0.00'));
        $this->post(self::URL)->assertStatus(405);
    }

    public function test_invoice_has_multiple_items_and_discount_applied_once(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $buyer = User::factory()->create();
        $this->invoice($buyer);
        $other = User::factory()->create();
        $this->invoice($other, '2026-12-02 08:00:00');
        $this->get(self::URL.'?q=Mug&customer=all&from=2026-12-01&to=2026-12-01')->assertInertia(fn (Assert $page) => $page->has('invoices.data', 1)->has('invoices.data.0.items', 2)->where('invoices.data.0.items.0.line_total', '20.00')->where('invoices.data.0.subtotal', '25.05')->where('invoices.data.0.discount', '2.51')->where('invoices.data.0.total', '22.54')->where('summary.spent', '22.54')->where('summary.quantity', 3));
        $this->get(self::URL.'?customer='.$buyer->id)->assertInertia(fn (Assert $page) => $page->where('summary.count', 1));
        $this->get('/dashboard/users/'.$buyer->id.'?customer='.$other->id)->assertInertia(fn (Assert $page) => $page->has('invoices.data', 1)->where('invoices.data.0.user_id', $buyer->id)->where('summary.spent', '22.54'));
    }

    public function test_summary_covers_all_pages_and_sorts_by_invoice_date(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $buyer = User::factory()->create();
        $first = $this->invoice($buyer, '2026-10-01 12:00:00');
        foreach (range(1, 12) as $i) {
            $last = $this->invoice($buyer);
        }
        $this->get(self::URL)->assertInertia(fn (Assert $p) => $p->where('filters.sort', 'newest')->where('invoices.data.0.id', $last->id)->has('invoices.data', 12)->where('summary.customers', 1)->where('summary.count', 13)->where('summary.spent', '293.02'));
        $this->get(self::URL.'?sort=oldest')->assertInertia(fn (Assert $p) => $p->where('filters.sort', 'oldest')->where('invoices.data.0.id', $first->id)->where('invoices.next_page_url', fn ($url) => str_contains($url, 'sort=oldest')));
    }

    public function test_snapshots_survive_changes_and_deletion(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $buyer = User::factory()->create();
        $invoice = $this->invoice($buyer);
        $product = new Product(['name' => 'Coffee', 'price' => '10', 'description' => 'Test', 'stock_quantity' => 1]);
        $product->images = ['cover.jpg'];
        $product->save();
        $invoice->items()->first()->update(['product_id' => $product->id]);
        $product->update(['price' => '50']);
        $this->get(self::URL)->assertInertia(fn (Assert $p) => $p->where('invoices.data.0.items.0.product.images.0', 'cover.jpg')->where('invoices.data.0.items.0.unit_price', '10.00'));
        $product->delete();
        $buyer->delete();
        $this->get(self::URL)->assertInertia(fn (Assert $p) => $p->where('invoices.data.0.user_id', null)->where('invoices.data.0.customer_name', $buyer->name)->where('invoices.data.0.items.0.product', null)->where('invoices.data.0.items.0.product_name', 'Coffee')->where('summary.spent', '22.54'));
    }

    public function test_fixed_discount_and_invalid_discounts(): void
    {
        $items = [['unit_price' => '5.00', 'quantity' => 3]];
        $calculator = new CalculateInvoiceTotals;
        $this->assertSame(1250, $calculator->execute($items, 'fixed', '2.50')['total_cents']);
        $this->assertSame(0, $calculator->execute($items, 'percentage', '100')['total_cents']);
        foreach ([['percentage', '101'], ['fixed', '15.01'], ['fixed', '-1']] as [$type,$value]) {
            try {
                $calculator->execute($items, $type, $value);
                $this->fail('Expected discount validation.');
            } catch (\InvalidArgumentException $e) {
                $this->assertSame('Invalid invoice discount.',$e->getMessage());
            }
        }
    }
}
