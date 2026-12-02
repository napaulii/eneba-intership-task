<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compact product representation for the store grid, homepage sections and search dropdown.
 * Expects the product to be loaded with Product::withListing().
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $cheapest = $this->offers->first(); // offers are in-stock, cheapest first

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'cover_image_url' => $this->cover_image_url,
            'platform' => $this->platform,
            'region' => $this->region,
            'genre' => $this->genre,
            'price_cents' => $cheapest?->price_cents,
            'original_price_cents' => $cheapest?->original_price_cents,
            'discount_percent' => $cheapest ? OfferResource::discountPercent($cheapest) : null,
            'offers_count' => $this->offers->count(),
        ];
    }
}
