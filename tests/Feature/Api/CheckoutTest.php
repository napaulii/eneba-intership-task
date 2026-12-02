<?php

use App\Enums\KeyStatus;
use App\Models\DigitalKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\QueryException;

function checkout(array $items, array $extra = []): array
{
    return ['items' => $items, 'payment_method' => 'card', ...$extra];
}

it('validates a cart using database prices and merges duplicates', function () {
    $offer = makeOffer(priceCents: 1500, keys: 5);
    $soldOut = makeOffer(keys: 0);

    $cart = $this->postJson('/api/cart/validate', ['items' => [
        // A tampered "price" field is simply ignored.
        ['offer_id' => $offer->id, 'quantity' => 2, 'price_cents' => 1],
        ['offer_id' => $offer->id, 'quantity' => 1],
        ['offer_id' => $soldOut->id, 'quantity' => 1],
        ['offer_id' => 99999, 'quantity' => 1],
    ]])->assertOk()->json();

    expect($cart['lines'])->toHaveCount(3)
        ->and($cart['lines'][0])->toMatchArray(['status' => 'ok', 'quantity' => 3, 'unit_price_cents' => 1500, 'line_total_cents' => 4500])
        ->and($cart['lines'][1]['status'])->toBe('sold_out')
        ->and($cart['lines'][2]['status'])->toBe('not_found')
        ->and($cart['total_cents'])->toBe(4500)
        ->and($cart['can_checkout'])->toBeFalse();
});

it('flags insufficient stock and validates the cart payload', function () {
    $offer = makeOffer(keys: 2);

    $this->postJson('/api/cart/validate', ['items' => [['offer_id' => $offer->id, 'quantity' => 4]]])
        ->assertJsonPath('lines.0.status', 'insufficient_stock')
        ->assertJsonPath('lines.0.stock', 2);

    $this->postJson('/api/cart/validate', ['items' => [['offer_id' => $offer->id, 'quantity' => 99]]])->assertUnprocessable();
    $this->postJson('/api/cart/validate', ['items' => []])->assertUnprocessable();
});

it('requires authentication for checkout and orders', function () {
    $offer = makeOffer();

    $this->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 1]]))->assertUnauthorized();
    $this->getJson('/api/orders')->assertUnauthorized();
    $this->getJson('/api/orders/1')->assertUnauthorized();
});

it('completes a purchase: charges DB prices and delivers distinct keys', function () {
    $user = User::factory()->create();
    $a = makeOffer(priceCents: 1500, keys: 4);
    $b = makeOffer(priceCents: 700, keys: 2);

    $response = $this->actingAs($user)->postJson('/api/checkout', checkout([
        ['offer_id' => $a->id, 'quantity' => 2],
        ['offer_id' => $b->id, 'quantity' => 1],
    ]))->assertCreated();

    $order = $response->json('data');
    $keys = collect($order['items'])->pluck('key');

    expect($order['total_cents'])->toBe(3700)
        ->and($order['status'])->toBe('completed')
        ->and($order['payment_status'])->toBe('paid')
        ->and($order['items'])->toHaveCount(3)
        ->and($keys->unique())->toHaveCount(3);

    expect(DigitalKey::where('status', KeyStatus::Sold->value)->count())->toBe(3)
        ->and(DigitalKey::where('offer_id', $a->id)->where('status', 'available')->count())->toBe(2)
        ->and(Order::count())->toBe(1);
});

it('never sells the same key twice', function () {
    $offer = makeOffer(keys: 3);
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $first = $this->actingAs($alice)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 2]]))->assertCreated();
    $second = $this->actingAs($bob)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 1]]))->assertCreated();

    $all = collect($first->json('data.items'))->pluck('key')->merge(collect($second->json('data.items'))->pluck('key'));
    expect($all->unique())->toHaveCount(3);

    // Stock is now exhausted: a third buyer is refused and nothing is created.
    $this->actingAs($alice)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 1]]))
        ->assertUnprocessable()
        ->assertJsonPath('reason', 'unavailable');
    expect(Order::count())->toBe(2);
});

it('enforces unique key assignment in the database itself', function () {
    $user = User::factory()->create();
    $offer = makeOffer(keys: 1);
    $this->actingAs($user)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 1]]))->assertCreated();

    $item = OrderItem::first();
    $order = Order::create(['user_id' => $user->id, 'total_cents' => 1, 'payment_status' => 'paid', 'status' => 'completed']);

    expect(fn () => OrderItem::create([
        'order_id' => $order->id, 'offer_id' => $offer->id, 'digital_key_id' => $item->digital_key_id, 'price_cents' => 1,
    ]))->toThrow(QueryException::class);
});

it('rolls back everything when one line cannot be fulfilled', function () {
    $user = User::factory()->create();
    $ok = makeOffer(keys: 3);
    $short = makeOffer(keys: 1);

    $this->actingAs($user)->postJson('/api/checkout', checkout([
        ['offer_id' => $ok->id, 'quantity' => 2],
        ['offer_id' => $short->id, 'quantity' => 2],
    ]))->assertUnprocessable()->assertJsonPath('cart.can_checkout', false);

    expect(Order::count())->toBe(0)
        ->and(OrderItem::count())->toBe(0)
        ->and(DigitalKey::where('status', KeyStatus::Sold->value)->count())->toBe(0);
});

it('warns when the price changed since the customer saw it', function () {
    $user = User::factory()->create();
    $offer = makeOffer(priceCents: 2000);

    $this->actingAs($user)->postJson('/api/checkout', checkout(
        [['offer_id' => $offer->id, 'quantity' => 1]],
        ['expected_total_cents' => 1000],
    ))->assertStatus(409)->assertJsonPath('reason', 'price_changed');

    expect(Order::count())->toBe(0);

    $this->actingAs($user)->postJson('/api/checkout', checkout(
        [['offer_id' => $offer->id, 'quantity' => 1]],
        ['expected_total_cents' => 2000],
    ))->assertCreated();
});

it('validates the checkout payload', function () {
    $user = User::factory()->create();
    $offer = makeOffer();

    $this->actingAs($user)->postJson('/api/checkout', ['items' => [['offer_id' => $offer->id, 'quantity' => 1]]])
        ->assertJsonValidationErrors('payment_method');
    $this->actingAs($user)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 0]]))
        ->assertJsonValidationErrors('items.0.quantity');
});

it('lets customers read only their own orders and keys', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $offer = makeOffer(keys: 2);

    $orderId = $this->actingAs($alice)->postJson('/api/checkout', checkout([['offer_id' => $offer->id, 'quantity' => 1]]))
        ->assertCreated()->json('data.id');
    $key = OrderItem::first()->digitalKey->key;

    // Owner sees the key on the detail page...
    $this->actingAs($alice)->getJson("/api/orders/{$orderId}")->assertOk()->assertJsonPath('data.items.0.key', $key);

    // ...but not in the list...
    $list = $this->actingAs($alice)->getJson('/api/orders')->assertOk();
    expect($list->getContent())->not->toContain($key);
    $list->assertJsonCount(1, 'data');

    // ...and other customers get nothing.
    $this->actingAs($bob)->getJson("/api/orders/{$orderId}")->assertForbidden();
    $this->actingAs($bob)->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
    $this->actingAs($bob)->getJson('/api/orders/9999')->assertNotFound();
});
