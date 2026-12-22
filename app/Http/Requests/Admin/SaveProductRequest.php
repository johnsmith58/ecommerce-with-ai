<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    /** @return array<string,mixed> */
    public function rules(): array
    {
        $product = $this->route('product');
        $existing = $product instanceof Product ? $product->images : [];

        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'description' => ['required', 'string', 'max:10000'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:categories,id'],
            'remove_images' => ['sometimes', 'array', 'max:8'],
            'remove_images.*' => ['required', 'string', 'distinct', Rule::in($existing)],
            'cover_index' => ['sometimes', 'integer', 'min:0', 'max:7'],
            'images' => [$product instanceof Product ? 'sometimes' : 'required', 'array', 'min:1', 'max:8'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
