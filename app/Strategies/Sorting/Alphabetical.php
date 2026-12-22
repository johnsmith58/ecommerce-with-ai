<?php

namespace App\Strategies\Sorting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Alphabetical implements SortStrategy
{
    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     */
    public function apply(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }
}
