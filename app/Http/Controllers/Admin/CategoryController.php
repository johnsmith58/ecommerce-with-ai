<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Categories\CreateCategory;
use App\Actions\Admin\Categories\DeleteCategory;
use App\Actions\Admin\Categories\ListCategories;
use App\Actions\Admin\Categories\UpdateCategory;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use App\Strategies\Sorting\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CategoryController
{
    public function index(Request $request, ListCategories $action): Response
    {
        $search = $request->string('q')->trim()->toString();
        $sort = SortOrder::tryFrom($request->string('sort')->toString()) ?? SortOrder::Name;
        $categories = $action->execute($search, $sort->strategy());

        return Inertia::render('dashboard/categories/index', ['categories' => $categories, 'search' => $search, 'sort' => $sort->value]);
    }

    public function create(): Response
    {
        return Inertia::render('dashboard/categories/form', ['category' => null]);
    }

    public function store(SaveCategoryRequest $request, CreateCategory $action): RedirectResponse
    {
        $category = $action->execute($request->validated());

        return to_route('dashboard.categories.show', $category)->with('status', 'Category created.');
    }

    public function show(Category $category): Response
    {
        return Inertia::render('dashboard/categories/show', compact('category'));
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('dashboard/categories/form', compact('category'));
    }

    public function update(SaveCategoryRequest $request, Category $category, UpdateCategory $action): RedirectResponse
    {
        $action->execute($category, $request->validated());

        return to_route('dashboard.categories.show', $category)->with('status', 'Category updated.');
    }

    public function destroy(Category $category, DeleteCategory $action): RedirectResponse
    {
        $action->execute($category);

        return to_route('dashboard.categories.index')->with('status', 'Category deleted.');
    }
}
