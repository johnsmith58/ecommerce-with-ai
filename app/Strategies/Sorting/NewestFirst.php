<?php

namespace App\Strategies\Sorting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class NewestFirst implements SortStrategy
{
    public function __construct(private readonly string $column) {}

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     */
    public function apply(Builder $query): void
    {
        $query->orderByDesc($this->column);
        if ($this->column !== 'id') {
            $query->orderByDesc('id');
        }
    }
}
