<?php

namespace App\Actions\Admin\Categories;

use App\Models\Category;
use Illuminate\Validation\ValidationException;

final class DeleteCategory
{
    public function execute(Category $category): void
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => 'Remove this category from its products before deleting it.']);
        }
        $category->delete();
    }
}
