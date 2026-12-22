<?php

namespace App\Actions\Admin\Categories;

use App\Models\Category;

final class UpdateCategory
{
    /** @param array{name:string,description?:string|null} $data */
    public function execute(Category $category, array $data): void
    {
        $category->update($data);
    }
}
