<?php

use App\Models\User;

it('sends guests to the login page for customer-only pages', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/checkout', '/orders', '/orders/1']);

it('renders customer pages for logged-in users', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/checkout')->assertInertia(fn ($page) => $page->component('shop/checkout'));
    $this->get('/orders')->assertInertia(fn ($page) => $page->component('shop/orders'));
    $this->get('/orders/7')->assertInertia(fn ($page) => $page->component('shop/order')->where('orderId', 7));
});

it('keeps public pages open to guests', function (string $url, string $component) {
    $this->get($url)->assertInertia(fn ($page) => $page->component($component));
})->with([
    ['/', 'shop/home'],
    ['/store', 'shop/store'],
    ['/cart', 'shop/cart'],
    ['/product/some-game', 'shop/product'],
]);

it('returns the customer to the page they wanted after logging in', function () {
    $user = User::factory()->create();

    $this->get('/checkout')->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/checkout');
});

it('returns a new customer to the intended page after registering', function () {
    $this->get('/checkout');

    $this->post(route('register.store'), [
        'name' => 'New Buyer',
        'email' => 'buyer@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect('/checkout');
});
