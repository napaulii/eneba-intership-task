<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Storefront pages. They are thin shells: all data is loaded from the JSON API (routes/api.php).
Route::inertia('/', 'shop/home')->name('home');
Route::inertia('store', 'shop/store')->name('store');
Route::get('product/{slug}', fn (string $slug) => Inertia::render('shop/product', ['slug' => $slug]))
    ->where('slug', '[a-z0-9\-]+')
    ->name('product.show');
Route::inertia('cart', 'shop/cart')->name('cart');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
