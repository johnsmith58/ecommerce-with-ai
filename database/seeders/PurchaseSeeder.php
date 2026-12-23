<?php

namespace Database\Seeders;

use App\Actions\Admin\Purchases\CalculateInvoiceTotals;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class PurchaseSeeder extends Seeder
{
    public function run(CalculateInvoiceTotals $calculate): void
    {
        if (! app()->environment('local')) {
            return;
        }
        $users = User::where('is_admin', false)->get();
        $products = Product::whereNotNull('price')->get();
        if ($users->isEmpty() || $products->isEmpty()) {
            $this->command?->warn('Sample invoices need a non-admin user and a priced product. No invoices added.');

            return;
        }
        DB::transaction(function () use ($users, $products, $calculate) {
            foreach (range(1, 30) as $i) {
                $number = sprintf('DEMO-%04d', $i);
                if (Invoice::where('number', $number)->exists()) {
                    continue;
                }
                $customer = $users->random();
                $items = [];
                foreach ($products->shuffle()->take(1 + $i % 4) as $product) {
                    $items[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'quantity' => random_int(1, 4),
                        'unit_price' => $product->price ?? throw new LogicException('A sample product requires a price.'),
                    ];
                }
                $totals = $calculate->execute($items);
                if ($i % 3 === 1) {
                    $totals = $calculate->execute($items, 'percentage', '10');
                }
                if ($i % 3 === 2) {
                    $totals = $calculate->execute($items, 'fixed', Invoice::money(min(500, intdiv($totals['subtotal_cents'], 5))));
                }
                $invoice = Invoice::factory()->create(['number' => $number, 'user_id' => $customer->id, 'customer_name' => $customer->name, 'customer_email' => $customer->email] + $totals);
                $invoice->items()->createMany($items);
            }
        });
    }
}
