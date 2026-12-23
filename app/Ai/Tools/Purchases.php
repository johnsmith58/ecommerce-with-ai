<?php

namespace App\Ai\Tools;

use App\Actions\Admin\Purchases\GetPurchaseSummary;
use App\Models\Invoice;

final class Purchases extends StoreReport
{
    protected const MODES = ['summary', 'invoices', 'top_customers', 'frequent_customers'];

    public function description(): string
    {
        return 'Net sales, discounts, units and invoices by purchase date. Search by customer name or invoice number. Top customers by net spend or frequent customers by invoice count.';
    }

    protected function report(array $filters): array
    {
        $query = $this->period(Invoice::query(), $filters);
        if ($search = $filters['search'] ?? null) {
            $query->whereAny(['customer_name', 'number'], 'like', "%$search%");
        }
        $summary = (new GetPurchaseSummary)->execute($query);
        $summary['net_sales'] = $summary['spent'];
        unset($summary['spent']);
        $summary['discounts'] = Invoice::money((clone $query)->sum('discount_cents'));
        $rows = $query->toBase()->limit(25);
        $summary['rows'] = match ($filters['mode']) {
            'summary' => [],
            'invoices' => $rows->latest('purchased_at')->get(['number', 'customer_name', 'purchased_at', 'total_cents', 'discount_cents']),
            default => $rows->groupBy('customer_email')->selectRaw('MAX(customer_name) as customer, COUNT(*) as invoices, SUM(total_cents) as net_cents')->orderByDesc($filters['mode'] === 'top_customers' ? 'net_cents' : 'invoices')->get()
        };

        return $summary;
    }
}
