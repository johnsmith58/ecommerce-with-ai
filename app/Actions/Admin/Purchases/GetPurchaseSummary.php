<?php

namespace App\Actions\Admin\Purchases;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Builder;

final class GetPurchaseSummary
{
    /** @param Builder<Invoice> $query
     * @return array{count:int,customers:int,quantity:int,spent:string} */
    public function execute(Builder $query): array
    {
        $totals = (clone $query)->toBase()->selectRaw('COUNT(*) AS invoices, COUNT(DISTINCT customer_email) AS customers, COALESCE(SUM(total_cents),0) AS spent')->first();
        $quantity = InvoiceItem::whereIn('invoice_id', (clone $query)->select('id'))->sum('quantity');

        return ['count' => (int) $totals->invoices, 'customers' => (int) $totals->customers, 'quantity' => (int) $quantity, 'spent' => Invoice::money((string) $totals->spent)];
    }
}
