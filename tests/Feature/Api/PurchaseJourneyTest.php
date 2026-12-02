<?php

use App\Enums\KeyStatus;
use App\Models\DigitalKey;
use App\Models\HomepageBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('lets a visitor go from the homepage to owning an activation key', function () {
    // Marketplace data: one product, two competing sellers.
    $cheap = makeOffer(['name' => 'Journey Game', 'slug' => 'journey-game'], priceCents: 1500, keys: 2);
    $pricey = makeOffer(priceCents: 2500, keys: 2, existing: $cheap->product);
    $block = HomepageBlock::create(['slug' => 'best', 'type' => 'product_list', 'title' => 'Best sellers', 'position' => 1]);
    $block->products()->attach($cheap->product_id, ['position' => 0]);

    // 1. Homepage and search find the game.
    $this->getJson('/api/home')->assertJsonPath('data.0.products.0.slug', 'journey-game');
    $this->getJson('/api/products?q=journy')->assertJsonPath('data.0.slug', 'journey-game'); // typo

    // 2. Product page compares both sellers.
    $offers = $this->getJson('/api/products/journey-game')->json('data.offers');
    expect(collect($offers)->pluck('price_cents')->all())->toBe([1500, 2500]);

    // 3. Cart is priced by the server.
    $items = [['offer_id' => $cheap->id, 'quantity' => 2]];
    $this->postJson('/api/cart/validate', ['items' => $items])->assertJsonPath('total_cents', 3000);

    // 4. A guest cannot check out, so they register (Fortify) and are logged in.
    $this->postJson('/api/checkout', ['items' => $items, 'payment_method' => 'card'])->assertUnauthorized();
    $this->post(route('register.store'), [
        'name' => 'Journey Buyer', 'email' => 'journey@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ]);
    $this->assertAuthenticated();

    // 5. Pay: 2 distinct keys delivered, stock reduced.
    $order = $this->postJson('/api/checkout', [
        'items' => $items, 'payment_method' => 'paypal', 'expected_total_cents' => 3000,
    ])->assertCreated()->json('data');

    expect($order['total_cents'])->toBe(3000)
        ->and(collect($order['items'])->pluck('key')->unique())->toHaveCount(2);
    expect(DigitalKey::where('offer_id', $cheap->id)->where('status', KeyStatus::Available->value)->count())->toBe(0);

    // 6. The product page now shows that offer as sold out; the other seller is still available.
    $offers = $this->getJson('/api/products/journey-game')->json('data.offers');
    expect(collect($offers)->firstWhere('id', $cheap->id)['in_stock'])->toBeFalse()
        ->and(collect($offers)->firstWhere('id', $pricey->id)['in_stock'])->toBeTrue();

    // 7. Order history lists it, and the keys are retrievable again from the order page.
    $this->getJson('/api/orders')->assertJsonCount(1, 'data');
    $this->getJson("/api/orders/{$order['id']}")->assertJsonPath('data.items.0.key', $order['items'][0]['key']);

    // 8. After logging out the order is no longer reachable.
    $this->post(route('logout'));
    $this->getJson("/api/orders/{$order['id']}")->assertUnauthorized();
});

it('does not run a query per product when listing the catalog', function () {
    $queries = function (int $products) {
        foreach (range(1, $products) as $i) {
            $offer = makeOffer(keys: 2);
            makeOffer(existing: $offer->product);
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/products?per_page=48')->assertOk();
        $this->getJson('/api/home')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $few = $queries(3);
    $many = $queries(12); // 15 products in total now

    expect($many)->toBe($few);
});

it('keeps order lookups free of per-item queries', function () {
    $user = User::factory()->create();
    foreach (range(1, 4) as $i) {
        $offer = makeOffer(keys: 3);
        $this->actingAs($user)->postJson('/api/checkout', [
            'items' => [['offer_id' => $offer->id, 'quantity' => 3]], 'payment_method' => 'card',
        ])->assertCreated();
    }

    DB::enableQueryLog();
    $this->actingAs($user)->getJson('/api/orders')->assertOk()->assertJsonCount(4, 'data');
    $withManyItems = count(DB::getQueryLog());

    expect($withManyItems)->toBeLessThan(12); // 4 orders x 3 items = 12 items, constant query count
});
