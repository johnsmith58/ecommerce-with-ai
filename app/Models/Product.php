<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** @property list<string> $images */
#[Fillable(['name', 'price', 'stock_quantity', 'description'])]
class Product extends Model
{
    protected $casts = ['price' => 'decimal:2', 'images' => 'array', 'stock_quantity' => 'integer'];

    /** @return BelongsToMany<Category,$this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }
}
