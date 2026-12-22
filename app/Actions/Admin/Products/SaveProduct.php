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
        $kept = array_values(array_diff($previous, $data['remove_images'] ?? []));
        $count = count($kept) + count($data['images'] ?? []);
        $cover = (int) ($data['cover_index'] ?? 0);
        if ($count < 1 || $count > 8 || $cover >= $count) {
            throw ValidationException::withMessages(['images' => 'Keep 1 to 8 images and select a cover from the gallery.']);
        }
        $uploads = [];
        try {
            foreach ($data['images'] ?? [] as $file) {
                $path = $file->store('products', 'public');
                if (! $path) {
                    throw ValidationException::withMessages(['images' => 'Image upload failed. Please try again.']);
                }
                $uploads[] = $path;
            }
            DB::transaction(function () use ($product, $kept, $uploads, $cover, $data) {
                $product->fill(collect($data)->only(['name', 'description', 'price', 'stock_quantity'])->all());
                // The first gallery image is the cover, including for existing products.
                $gallery = [...$kept, ...$uploads];
                $selected = array_splice($gallery, $cover, 1);
                $product->images = [...$selected, ...$gallery];
                $product->save();
                $product->categories()->sync($data['category_ids']);
            });
        } catch (Throwable $error) {
            if ($uploads) {
                Storage::disk('public')->delete($uploads);
            }
            throw $error;
        }
        if ($removed = array_diff($previous, $kept)) {
            Storage::disk('public')->delete($removed);
        }

        return $product;
    }
}
