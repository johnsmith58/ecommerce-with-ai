<?php

namespace App\Strategies\Sorting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface SortStrategy
{
    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     */
    public function apply(Builder $query): void;
}
