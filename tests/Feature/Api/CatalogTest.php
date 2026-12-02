<?php

use App\Models\HomepageBlock;

it('lists only products that have stock', function () {
    makeOffer(['name' => 'In Stock Game'], keys: 2);
    makeOffer(['name' => 'Sold Out Game'], keys: 0);

    $names = collect($this->getJson('/api/products')->assertOk()->json('data'))->pluck('name');

    expect($names)->toContain('In Stock Game')->not->toContain('Sold Out Game');
});

it('shows the cheapest in-stock price and discount on a product card', function () {
    $product = makeOffer(['name' => 'Deal Game'], priceCents: 1500, originalCents: 2000)->product;
    makeOffer(priceCents: 900, keys: 0, existing: $product); // cheaper, but sold out: ignored

    $card = $this->getJson('/api/products')->json('data.0');

    expect($card['price_cents'])->toBe(1500)->and($card['discount_percent'])->toBe(25);
});

it('searches partial names case-insensitively', function () {
    makeOffer(['name' => 'Elden Ring']);
    makeOffer(['name' => 'Stardew Valley']);

    $this->getJson('/api/products?q=ELDEN')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Elden Ring');
    $this->getJson('/api/products?q=ring')->assertJsonCount(1, 'data');
    $this->getJson('/api/products?q=valley%20star')->assertJsonCount(1, 'data');
});

it('tolerates typos in search', function () {
    makeOffer(['name' => 'Cyberpunk 2077']);
    makeOffer(['name' => 'Stardew Valley']);

    $this->getJson('/api/products?q=cyberpnk')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Cyberpunk 2077');
    $this->getJson('/api/products?q=stardwe')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Stardew Valley');
    $this->getJson('/api/products?q=zzzzzzzz')->assertJsonCount(0, 'data');
});

it('treats SQL wildcards in the search term literally', function () {
    makeOffer(['name' => 'Elden Ring']);

    $this->getJson('/api/products?q=%25')->assertJsonCount(0, 'data');
});

it('filters by platform and region', function () {
    makeOffer(['name' => 'A', 'platform' => 'Steam', 'region' => 'Global']);
    makeOffer(['name' => 'B', 'platform' => 'Xbox', 'region' => 'Europe']);
    makeOffer(['name' => 'C', 'platform' => 'Xbox', 'region' => 'Global']);

    $names = fn (string $qs) => collect($this->getJson("/api/products?{$qs}")->json('data'))->pluck('name')->sort()->values()->all();

    expect($names('platform[]=Xbox'))->toBe(['B', 'C'])
        ->and($names('platform=Xbox,Steam'))->toBe(['A', 'B', 'C'])
        ->and($names('region[]=Europe'))->toBe(['B'])
        ->and($names('platform[]=Xbox&region[]=Global'))->toBe(['C']);
});

it('filters by price range in euros', function () {
    makeOffer(['name' => 'Cheap'], priceCents: 500);
    makeOffer(['name' => 'Mid'], priceCents: 2000);
    makeOffer(['name' => 'Pricey'], priceCents: 6000);

    $names = fn (string $qs) => collect($this->getJson("/api/products?{$qs}")->json('data'))->pluck('name')->sort()->values()->all();

    expect($names('min_price=10&max_price=30'))->toBe(['Mid'])
        ->and($names('max_price=20'))->toBe(['Cheap', 'Mid'])
        ->and($names('min_price=20'))->toBe(['Mid', 'Pricey']);
});

it('sorts by price and name', function () {
    makeOffer(['name' => 'B Game'], priceCents: 3000);
    makeOffer(['name' => 'C Game'], priceCents: 1000);
    makeOffer(['name' => 'A Game'], priceCents: 2000);

    $names = fn (string $sort) => collect($this->getJson("/api/products?sort={$sort}")->json('data'))->pluck('name')->all();

    expect($names('price_asc'))->toBe(['C Game', 'A Game', 'B Game'])
        ->and($names('price_desc'))->toBe(['B Game', 'A Game', 'C Game'])
        ->and($names('name_asc'))->toBe(['A Game', 'B Game', 'C Game'])
        ->and($names('name_desc'))->toBe(['C Game', 'B Game', 'A Game']);
});

it('paginates results', function () {
    foreach (range(1, 5) as $i) {
        makeOffer(['name' => "Game P{$i}"]);
    }

    $this->getJson('/api/products?per_page=2&page=3')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 5)
        ->assertJsonPath('meta.last_page', 3);
});

it('rejects invalid query parameters', function () {
    $this->getJson('/api/products?platform[]=Sega&sort=bogus&per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['platform.0', 'sort', 'per_page']);

    $this->getJson('/api/products?min_price=30&max_price=10')->assertJsonValidationErrors('max_price');
    $this->getJson('/api/products?min_price=-5')->assertJsonValidationErrors('min_price');
});

it('returns filter options with counts', function () {
    makeOffer(['platform' => 'Steam'], priceCents: 500);
    makeOffer(['platform' => 'Steam'], priceCents: 4000);
    makeOffer(['platform' => 'Xbox', 'region' => 'Europe'], priceCents: 1000, keys: 0); // not sellable

    $this->getJson('/api/filters')
        ->assertOk()
        ->assertJsonPath('platforms.0', ['value' => 'Steam', 'count' => 2])
        ->assertJsonCount(1, 'platforms')
        ->assertJsonPath('price.min_cents', 500)
        ->assertJsonPath('price.max_cents', 4000);
});

it('serves the homepage from the database', function () {
    $offer = makeOffer(['name' => 'Featured Game']);
    $soldOut = makeOffer(['name' => 'Hidden Game'], keys: 0);

    HomepageBlock::create(['slug' => 'hero', 'type' => 'banner', 'title' => 'Big Sale', 'position' => 1, 'payload' => ['cta_label' => 'Go']]);
    $list = HomepageBlock::create(['slug' => 'best-sellers', 'type' => 'product_list', 'title' => 'Best sellers', 'position' => 2]);
    $list->products()->attach([$offer->product_id => ['position' => 0], $soldOut->product_id => ['position' => 1]]);
    HomepageBlock::create(['slug' => 'off', 'type' => 'banner', 'title' => 'Inactive', 'position' => 0, 'is_active' => false]);

    $data = $this->getJson('/api/home')->assertOk()->json('data');

    expect(collect($data)->pluck('slug')->all())->toBe(['hero', 'best-sellers'])
        ->and($data[0]['title'])->toBe('Big Sale')
        ->and($data[0]['payload']['cta_label'])->toBe('Go')
        ->and(collect($data[1]['products'])->pluck('name')->all())->toBe(['Featured Game']);
});

it('shows a product with all offers and never exposes keys', function () {
    $first = makeOffer(['name' => 'Compare Me', 'slug' => 'compare-me'], priceCents: 2500);
    makeOffer(priceCents: 1800, existing: $first->product);
    makeOffer(priceCents: 1000, keys: 0, existing: $first->product); // sold out: listed last

    $response = $this->getJson('/api/products/compare-me')->assertOk();
    $offers = $response->json('data.offers');

    expect(collect($offers)->pluck('price_cents')->all())->toBe([1800, 2500, 1000])
        ->and($offers[2]['in_stock'])->toBeFalse()
        ->and($offers[0])->toHaveKeys(['id', 'seller', 'stock'])
        ->and($response->getContent())->not->toContain($first->digitalKeys()->first()->key);

    $this->getJson('/api/products/does-not-exist')->assertNotFound();
});

it('ranks search results by relevance, then paginates and filters them', function () {
    makeOffer(['name' => 'Boring Game', 'platform' => 'Steam']);          // "ring" inside a word: last
    makeOffer(['name' => 'Elden Ring', 'platform' => 'Xbox']);            // word starts with "ring": second
    makeOffer(['name' => 'Ring Fit Adventure', 'platform' => 'Steam']);   // name starts with "ring": first

    $names = fn (string $qs) => collect($this->getJson("/api/products?q=ring{$qs}")->json('data'))->pluck('name')->all();

    expect($names(''))->toBe(['Ring Fit Adventure', 'Elden Ring', 'Boring Game'])
        ->and($names('&per_page=2'))->toBe(['Ring Fit Adventure', 'Elden Ring'])
        ->and($names('&per_page=2&page=2'))->toBe(['Boring Game'])
        ->and($names('&platform[]=Steam'))->toBe(['Ring Fit Adventure', 'Boring Game'])
        ->and($names('&sort=name_asc'))->toBe(['Boring Game', 'Elden Ring', 'Ring Fit Adventure']);

    $this->getJson('/api/products?q=ring&per_page=2')->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
});

it('handles hostile or unusual search input safely', function (string $term) {
    makeOffer(['name' => 'Elden Ring']);

    $this->getJson('/api/products?'.http_build_query(['q' => $term]))
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
})->with([
    "' OR 1=1 --",
    '"; DROP TABLE products; --',
    '%_\\',
    '<script>alert(1)</script>',
    'Ünïcödé ✓ 🎮',
    '   ',
]);

it('rejects over-long search terms', function () {
    $this->getJson('/api/products?q='.str_repeat('a', 101))->assertJsonValidationErrors('q');
});

it('rate limits the API', function () {
    foreach (range(1, 120) as $i) {
        $this->getJson('/api/filters')->assertOk();
    }

    $this->getJson('/api/filters')->assertStatus(429);
});
