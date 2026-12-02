<?php

namespace App\Http\Resources;

use App\Models\HomepageBlock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HomepageBlock */
class HomepageBlockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'type' => $this->type,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'payload' => $this->payload,
            'products' => ProductCardResource::collection($this->whenLoaded('products')),
        ];
    }
}
