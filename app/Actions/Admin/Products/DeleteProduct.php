<?php

namespace App\Actions\Admin\Products;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

final class DeleteProduct
{
    public function execute(Product $product): void
    {
        if ($product->delete()) {
            Storage::disk('public')->delete($product->images);
        }
    }
}
