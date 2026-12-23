<?php

namespace App\Actions\Admin\Purchases;

use App\Models\Invoice;
use App\Strategies\Sorting\NewestFirst;
use App\Strategies\Sorting\OldestFirst;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class ListPurchases
{
    public function __construct(private GetPurchaseSummary $summary) {}

    /** @return array<string,mixed> */
    public function execute(Request $request, ?int $userId = null): array
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255', 'customer' => 'nullable|exclude_if:customer,all|integer', 'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'sort' => 'nullable|in:newest,oldest',
        ]);
        $filters['sort'] ??= 'newest';
        $query = Invoice::query();
        if ($userId !== null || isset($filters['customer'])) {
            $query->where('user_id', $userId ?? $filters['customer']);
        }
        if (isset($filters['q'])) {
            $pattern = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->whereAny(['number', 'customer_name', 'customer_email'], 'like', $pattern)->orWhereHas('items', fn ($items) => $items->where('product_name', 'like', $pattern)));
        }
        if (isset($filters['from'])) {
            $query->where('purchased_at', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('purchased_at', '<', Carbon::parse($filters['to'])->addDay());
        }
        $summary = $this->summary->execute($query);
        $strategy = $filters['sort'] === 'oldest' ? new OldestFirst('purchased_at') : new NewestFirst('purchased_at');
        $strategy->apply($query);
        $invoices = $query->with('items.product:id,images')->paginate(12)->withQueryString();

        return compact('summary', 'invoices', 'filters');
    }
}
