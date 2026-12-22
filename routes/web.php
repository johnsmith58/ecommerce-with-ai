<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->middleware('can:access-admin')->group(function () {
        Route::resource('products', ProductController::class);
        Route::resource('users', UserController::class);
        Route::resource('categories', CategoryController::class);
    });
});

require __DIR__.'/settings.php';
