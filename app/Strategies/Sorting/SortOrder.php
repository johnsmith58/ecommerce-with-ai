<?php

namespace App\Strategies\Sorting;

enum SortOrder: string
{
    case Name = 'name';
    case Newest = 'newest';

    public function strategy(string $newestColumn = 'created_at'): SortStrategy
    {
        return match ($this) {
            self::Name => new Alphabetical,
            self::Newest => new NewestFirst($newestColumn),
        };
    }
}
