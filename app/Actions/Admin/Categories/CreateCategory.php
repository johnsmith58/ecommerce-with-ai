<?php

namespace App\Actions\Admin\Categories;

use App\Models\Category;

final class CreateCategory
{
    /** @param array{name:string,description?:string|null} $data */
    public function execute(array $data): Category
    {
        return Category::create($data);
    }
}
