<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Activation keys are only included after calling ->withKeys(), which the controller does
 * for single orders that were already authorized as belonging to the current user.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    private bool $withKeys = false;

    public function withKeys(): static
    {
        $this->withKeys = true;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'total_cents' => $this->total_cents,
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'price_cents' => $item->price_cents,
                'product' => [
                    'name' => $item->offer->product->name,
                    'slug' => $item->offer->product->slug,
                    'cover_image_url' => $item->offer->product->cover_image_url,
                    'platform' => $item->offer->product->platform,
                    'region' => $item->offer->product->region,
                ],
                'seller' => ['name' => $item->offer->seller->name],
                ...($this->withKeys ? ['key' => $item->digitalKey->key] : []),
            ])->values(),
        ];
    }
}
