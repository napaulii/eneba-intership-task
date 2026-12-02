<?php

use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\FilterController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// All routes below are prefixed with /api and named api.* (see bootstrap/app.php).

// Public marketplace data
Route::get('home', HomeController::class)->name('home');
Route::get('filters', FilterController::class)->name('filters');
Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::post('cart/validate', [CartController::class, 'validate'])->middleware('throttle:60,1')->name('cart.validate');

// Customer-only: checkout and order history
Route::middleware('auth')->group(function () {
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});
