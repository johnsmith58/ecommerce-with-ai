<?php

namespace App\Ai\Tools;

use App\Models\User;

final class Users extends StoreReport
{
    protected const MODES = ['summary', 'accounts'];

    public function description(): string
    {
        return 'Account counts and verification by registration date. Search by name. Accounts include lifetime linked invoice count and net spend.';
    }

    protected function report(array $filters): array
    {
        $query = $this->period(User::where('name', 'like', '%'.($filters['search'] ?? '').'%'), $filters, 'created_at');
        $result = ['registered' => $query->count(), 'verified' => (clone $query)->whereNotNull('email_verified_at')->count()];
        if ($filters['mode'] === 'accounts') {
            $result['accounts'] = $query->toBase()->selectRaw('name, created_at, email_verified_at IS NOT NULL as verified, (SELECT COUNT(*) FROM invoices WHERE user_id=users.id) as invoices, (SELECT COALESCE(SUM(total_cents),0) FROM invoices WHERE user_id=users.id) as net_cents')->latest()->limit(25)->get();
        }

        return $result;
    }
}
