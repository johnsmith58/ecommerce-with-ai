<?php

namespace App\Actions\Admin\Products;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SaveProduct
{
    /** @param array<string,mixed> $data */
    public function execute(Product $product, array $data): Product
    {
        $previous = $product->images ?? [];
        $uploads = [];
        try {
            foreach ($data['images'] ?? [] as $file) {
                $path = $file->store('products', 'public');
                if (! $path) {
                    throw ValidationException::withMessages(['images' => 'Image upload failed. Please try again.']);
                }
                $uploads[] = $path;
            }
            DB::transaction(function () use ($product, $uploads, $data) {
                $product->fill(collect($data)->only(['name', 'description', 'stock_quantity'])->all());
                if ($uploads) {
                    $product->images = $uploads;
                }
                $product->save();
                $product->categories()->sync($data['category_ids']);
            });
        } catch (Throwable $error) {
            if ($uploads) {
                Storage::disk('public')->delete($uploads);
            }
            throw $error;
        }
        if ($uploads && $previous) {
            Storage::disk('public')->delete($previous);
        }

        return $product;
    }
}
