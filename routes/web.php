<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->middleware('can:access-admin')->group(function () {
        Route::prefix('products/images')->name('products.images.')->middleware('can:generate-product-image')
            ->controller(ProductImageController::class)->group(function () {
                Route::post('generate', 'store')->middleware('throttle:6,1,generate-image')->name('generate');
                Route::get('{generation}', 'show')->name('status');
                Route::get('{generation}/preview', 'preview')->name('preview');
                Route::delete('{generation}', 'destroy')->name('discard');
            });
        Route::resource('products', ProductController::class);
        Route::resource('users', UserController::class);
        Route::resource('categories', CategoryController::class);
    });
});

require __DIR__.'/settings.php';
