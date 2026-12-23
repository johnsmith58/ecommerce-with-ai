<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Purchases\ListPurchases;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PurchaseController
{
    public function index(Request $request, ListPurchases $action): Response
    {
        return Inertia::render('dashboard/purchases/index', $action->execute($request) + [
            'customers' => User::whereIn('id', Invoice::select('user_id'))->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }
}
