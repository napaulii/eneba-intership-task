<?php

namespace App\Http\Resources;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'cover_image_url' => $this->cover_image_url,
            'platform' => $this->platform,
            'region' => $this->region,
            'genre' => $this->genre,
            'release_date' => $this->release_date?->toDateString(),
            // In-stock offers first, then cheapest first. Sold-out offers are shown but disabled.
            'offers' => OfferResource::collection(
                $this->offers->sort(fn (Offer $a, Offer $b) => [$b->stock > 0, $a->price_cents] <=> [$a->stock > 0, $b->price_cents])->values()
            ),
        ];
    }
}
