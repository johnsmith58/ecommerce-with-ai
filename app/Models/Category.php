<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description'])]
class Category extends Model
{
    /** @return BelongsToMany<Product,$this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
