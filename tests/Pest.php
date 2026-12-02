<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Marketplace test helpers
|--------------------------------------------------------------------------
*/

use App\Enums\KeyStatus;
use App\Models\DigitalKey;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Support\Str;

/** Create a product (unless one is given) with a seller offer and $keys unsold keys. */
function makeOffer(array $product = [], int $priceCents = 1000, int $keys = 3, ?Product $existing = null, ?Seller $seller = null, ?int $originalCents = null): Offer
{
    static $n = 0;
    $n++;

    $product = $existing ?? Product::create(array_merge([
        'name' => "Game {$n}",
        'slug' => "game-{$n}",
        'description' => 'A test game.',
        'platform' => 'Steam',
        'region' => 'Global',
        'genre' => 'Action',
    ], $product));

    $offer = Offer::create([
        'product_id' => $product->id,
        'seller_id' => ($seller ?? Seller::create(['name' => "Seller {$n}", 'rating' => 4.5]))->id,
        'price_cents' => $priceCents,
        'original_price_cents' => $originalCents,
    ]);

    for ($i = 0; $i < $keys; $i++) {
        DigitalKey::create(['offer_id' => $offer->id, 'key' => strtoupper(Str::random(15)), 'status' => KeyStatus::Available]);
    }

    return $offer;
}
