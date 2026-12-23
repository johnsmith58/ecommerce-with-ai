<?php

namespace App\Ai\Tools;

use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;

final class Products extends StoreReport
{
    protected const MODES = ['inventory', 'best_sellers'];

    public function description(): string
    {
        return 'Current inventory sorted by lowest stock, price and categories. For best sellers rank by units sold in purchase date range. Search by product name.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [...parent::schema($schema), 'below' => $schema->integer()->description('Exclusive stock threshold for inventory')->nullable()];
    }

    protected function report(array $filters): array
    {
        $search = '%'.($filters['search'] ?? '').'%';
        if ($filters['mode'] === 'best_sellers') {
            $items = InvoiceItem::query()->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')->where('product_name', 'like', $search);

            return ['products' => $this->period($items, $filters)->toBase()->groupBy('product_id', 'product_name')->selectRaw('product_name, SUM(quantity) as units, SUM(unit_price * quantity) as gross')->orderByDesc('units')->limit(25)->get()];
        }
        $products = Product::where('name', 'like', $search);
        if (isset($filters['below'])) {
            $products->where('stock_quantity', '<', $filters['below']);
        }

        return ['count' => $products->count(), 'units' => $products->sum('stock_quantity'), 'products' => $products->with('categories:id,name')->orderBy('stock_quantity')->limit(25)->get(['id', 'name', 'price', 'stock_quantity'])];
    }
}
