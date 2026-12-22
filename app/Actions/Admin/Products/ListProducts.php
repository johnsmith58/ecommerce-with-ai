<?php

namespace App\Actions\Admin\Products;

use App\Models\Product;
use App\Strategies\Sorting\SortStrategy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListProducts
{
    /** @return LengthAwarePaginator<int,Product> */
    public function execute(string $search, SortStrategy $sort): LengthAwarePaginator
    {
        $query = Product::query()->with('categories:id,name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }
        $sort->apply($query);

        return $query->paginate(12)->withQueryString();
    }
}
