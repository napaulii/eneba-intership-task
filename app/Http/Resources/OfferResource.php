<?php

namespace App\Http\Resources;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A seller's offer on a product page. Never includes the activation keys themselves,
 * only how many are left (`stock`). Expects `seller` and a `stock` count to be loaded.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price_cents' => $this->price_cents,
            'original_price_cents' => $this->original_price_cents,
            'discount_percent' => self::discountPercent($this->resource),
            'in_stock' => $this->stock > 0,
            'stock' => (int) $this->stock,
            'seller' => [
                'id' => $this->seller->id,
                'name' => $this->seller->name,
                'rating' => (float) $this->seller->rating,
            ],
        ];
    }

    public static function discountPercent(Offer $offer): ?int
    {
        if (! $offer->original_price_cents || $offer->original_price_cents <= $offer->price_cents) {
            return null;
        }

        return (int) round((1 - $offer->price_cents / $offer->original_price_cents) * 100);
    }
}
