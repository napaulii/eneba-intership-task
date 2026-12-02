<?php

namespace App\Services;

use App\Enums\KeyStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Models\DigitalKey;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(private readonly CartPricer $pricer) {}

    /**
     * Turn a cart into a paid order and hand out one unsold key per purchased unit.
     *
     * Everything happens in ONE transaction: if anything fails (sold out, price changed...)
     * nothing is saved, so we never charge for keys we could not deliver.
     *
     * @param  list<array{offer_id: int, quantity: int}>  $items
     * @param  int|null  $expectedTotalCents  total the customer saw; mismatch => price changed
     */
    public function placeOrder(User $user, array $items, ?int $expectedTotalCents = null): Order
    {
        return DB::transaction(function () use ($user, $items, $expectedTotalCents) {
            // Prices and stock come from the database, never from the request.
            $priced = $this->pricer->price($items);

            if (! $priced['can_checkout']) {
                throw new CheckoutException(
                    'Some items in your cart are no longer available.',
                    'unavailable',
                    422,
                    ['cart' => $priced],
                );
            }

            if ($expectedTotalCents !== null && $expectedTotalCents !== $priced['total_cents']) {
                throw new CheckoutException(
                    'Prices changed since you added these items. Please review your cart.',
                    'price_changed',
                    409,
                    ['cart' => $priced],
                );
            }

            // --- Simulated payment: no real processing, always succeeds. ---
            $order = $user->orders()->create([
                'total_cents' => $priced['total_cents'],
                'payment_status' => PaymentStatus::Paid,
                'status' => OrderStatus::Completed,
            ]);

            // Lock offers in a fixed order so two checkouts can't deadlock each other.
            $lines = collect($priced['lines'])->sortBy('offer_id');

            foreach ($lines as $line) {
                // lockForUpdate(): a concurrent checkout waits here until we commit,
                // then sees these keys as sold instead of grabbing them too.
                $keys = DigitalKey::query()
                    ->where('offer_id', $line['offer_id'])
                    ->where('status', KeyStatus::Available->value)
                    ->orderBy('id')
                    ->limit($line['quantity'])
                    ->lockForUpdate()
                    ->get();

                if ($keys->count() < $line['quantity']) {
                    throw new CheckoutException('An item just sold out. Please review your cart.', 'unavailable', 409);
                }

                foreach ($keys as $key) {
                    // Conditional update: only succeeds if the key is STILL available.
                    $claimed = DigitalKey::query()
                        ->whereKey($key->id)
                        ->where('status', KeyStatus::Available->value)
                        ->update(['status' => KeyStatus::Sold->value, 'sold_at' => now()]);

                    if ($claimed !== 1) {
                        throw new CheckoutException('An item just sold out. Please review your cart.', 'unavailable', 409);
                    }

                    // order_items.digital_key_id is UNIQUE: the database itself refuses a double sale.
                    $order->items()->create([
                        'offer_id' => $line['offer_id'],
                        'digital_key_id' => $key->id,
                        'price_cents' => $line['unit_price_cents'],
                    ]);
                }
            }

            return $order;
        });
    }
}
