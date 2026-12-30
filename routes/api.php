<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/{product}', [ProductController::class, 'show'])
            ->where('product', '[0-9]{1,18}')->name('products.show');
        Route::get('products/stock/{product}', [ProductController::class, 'stock'])
            ->where('product', '[0-9]{1,18}')->name('products.stock');

        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->where('order', '[0-9]{1,18}')->name('orders.show');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])
            ->where('order', '[0-9]{1,18}')->name('orders.invoice');
    });
});
