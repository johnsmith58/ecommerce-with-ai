<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Products\DeleteProduct;
use App\Actions\Admin\Products\ListProducts;
use App\Actions\Admin\Products\SaveProduct;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Strategies\Sorting\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProductController
{
    public function index(Request $request, ListProducts $action): Response
    {
        $search = $request->string('q')->trim()->toString();
        $sort = SortOrder::tryFrom($request->string('sort')->toString()) ?? SortOrder::Name;
        $products = $action->execute($search, $sort->strategy());

        return Inertia::render('dashboard/products/index', ['products' => $products, 'search' => $search, 'sort' => $sort->value]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(SaveProductRequest $request, SaveProduct $action): RedirectResponse
    {
        $product = $action->execute(new Product, $request->validated());

        return to_route('dashboard.products.show', $product)->with('status', 'Product created.');
    }

    public function show(Product $product): Response
    {
        return Inertia::render('dashboard/products/show', ['product' => $product->load('categories:id,name')]);
    }

    public function edit(Product $product): Response
    {
        return $this->form($product);
    }

    private function form(?Product $product): Response
    {
        $limit = ini_parse_quantity((string) ini_get('post_max_size'));

        return Inertia::render('dashboard/products/form', [
            'canGenerate' => request()->user()->can('generate-product-image'),
            'product' => $product?->load('categories:id,name'),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'uploadLimit' => $limit > 0 ? max(0, $limit - 65536) : 16777216,
        ]);
    }

    public function update(SaveProductRequest $request, Product $product, SaveProduct $action): RedirectResponse
    {
        $action->execute($product, $request->validated());

        return to_route('dashboard.products.show', $product)->with('status', 'Product updated.');
    }

    public function destroy(Product $product, DeleteProduct $action): RedirectResponse
    {
        $action->execute($product);

        return to_route('dashboard.products.index')->with('status', 'Product deleted.');
    }
}
