<?php

namespace App\Ai\Tools;

use App\Models\Category;
use App\Models\InvoiceItem;

final class Categories extends StoreReport
{
    protected const MODES = ['product_counts', 'gross_sales'];

    public function description(): string
    {
        return 'Categories ranked by current product count or gross sales by purchase date before invoice discounts. Uses current category membership so categories may overlap. Search by category name.';
    }

    protected function report(array $filters): array
    {
        $query = Category::where('name', 'like', '%'.($filters['search'] ?? '').'%');
        $sales = InvoiceItem::query()->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('category_product', 'category_product.product_id', '=', 'invoice_items.product_id')
            ->whereColumn('category_product.category_id', 'categories.id')->selectRaw('COALESCE(SUM(quantity * unit_price),0)');

        return ['count' => $query->count(), 'categories' => $query->select('name')->withCount('products')->selectSub($this->period($sales, $filters), 'gross_sales')->orderByDesc($filters['mode'] === 'product_counts' ? 'products_count' : 'gross_sales')->limit(25)->get()];
    }
}
