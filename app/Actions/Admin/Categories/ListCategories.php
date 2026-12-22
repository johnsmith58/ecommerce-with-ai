<?php

namespace App\Actions\Admin\Categories;

use App\Models\Category;
use App\Strategies\Sorting\SortStrategy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListCategories
{
    /** @return LengthAwarePaginator<int,Category> */
    public function execute(string $search, SortStrategy $sort): LengthAwarePaginator
    {
        $query = Category::query();
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }
        $sort->apply($query);

        return $query->paginate(12)->withQueryString();
    }
}
