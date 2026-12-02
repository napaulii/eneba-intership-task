<?php

namespace App\Services;

use App\Models\Offer;

/**
 * The single source of truth for cart prices and availability.
 * The frontend only sends offer ids and quantities; everything else is read from the database.
 */
class CartPricer
{
    public const MAX_QUANTITY = 5;

    /**
     * @param  list<array{offer_id: int, quantity: int}>  $items
     * @return array{lines: list<array<string, mixed>>, total_cents: int, can_checkout: bool}
     */
    public function price(array $items): array
    {
        // Merge duplicate offers into one line and cap quantity.
        $quantities = [];
        foreach ($items as $item) {
            $id = (int) $item['offer_id'];
            $quantities[$id] = min(self::MAX_QUANTITY, ($quantities[$id] ?? 0) + (int) $item['quantity']);
        }

        $offers = Offer::query()
            ->with(['product', 'seller'])
            ->withCount(['digitalKeys as stock' => Offer::unsoldKeys()])
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        $lines = [];
        $total = 0;
        $allOk = $quantities !== [];

        foreach ($quantities as $offerId => $quantity) {
            $offer = $offers->get($offerId);

            if (! $offer) {
                $lines[] = ['offer_id' => $offerId, 'quantity' => $quantity, 'status' => 'not_found'];
                $allOk = false;

                continue;
            }

            $status = match (true) {
                $offer->stock === 0 => 'sold_out',
                $offer->stock < $quantity => 'insufficient_stock',
                default => 'ok',
            };
            $lineTotal = $offer->price_cents * $quantity;

            if ($status === 'ok') {
                $total += $lineTotal;
            } else {
                $allOk = false;
            }

            $lines[] = [
                'offer_id' => $offer->id,
                'quantity' => $quantity,
                'status' => $status,
                'stock' => (int) $offer->stock,
                'unit_price_cents' => $offer->price_cents,
                'original_price_cents' => $offer->original_price_cents,
                'line_total_cents' => $lineTotal,
                'product' => [
                    'name' => $offer->product->name,
                    'slug' => $offer->product->slug,
                    'cover_image_url' => $offer->product->cover_image_url,
                    'platform' => $offer->product->platform,
                    'region' => $offer->product->region,
                ],
                'seller' => ['name' => $offer->seller->name, 'rating' => (float) $offer->seller->rating],
            ];
        }

        return ['lines' => $lines, 'total_cents' => $total, 'can_checkout' => $allOk];
    }
}
