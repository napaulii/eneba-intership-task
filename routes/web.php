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

// Pages that need a customer account. Guests are sent to the login page and, after logging in
// or registering, Laravel returns them to the page they originally asked for ("intended" URL).
Route::middleware('auth')->group(function () {
    Route::inertia('checkout', 'shop/checkout')->name('checkout');
    Route::inertia('orders', 'shop/orders')->name('orders.index');
    Route::get('orders/{order}', fn (int $order) => Inertia::render('shop/order', ['orderId' => $order]))
        ->whereNumber('order')
        ->name('orders.show');

    // The starter kit's dashboard is replaced by the order history.
    Route::redirect('dashboard', '/orders')->name('dashboard');
});

require __DIR__.'/settings.php';
