<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomepageBlockResource;
use App\Models\HomepageBlock;
use App\Models\Offer;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HomeController extends Controller
{
    /** GET /api/home: the banner and product sections, in display order. */
    public function __invoke(): AnonymousResourceCollection
    {
        $blocks = HomepageBlock::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->with(['products' => fn ($products) => $products
                ->withListing()
                ->whereHas('offers', Offer::inStockConstraint())])
            ->get();

        return HomepageBlockResource::collection($blocks);
    }
}
