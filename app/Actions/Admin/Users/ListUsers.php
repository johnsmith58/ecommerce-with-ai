<?php

namespace App\Actions\Admin\Users;

use App\Models\User;
use App\Strategies\Sorting\SortStrategy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListUsers
{
    /** @return LengthAwarePaginator<int, User> */
    public function execute(string $search, SortStrategy $sort): LengthAwarePaginator
    {
        $query = User::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"));

        $sort->apply($query);

        return $query->paginate(12)->withQueryString();
    }
}
