<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Offer;
use App\Models\Product;
use App\Services\ProductCatalog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /** GET /api/products?q=&platform[]=&region[]=&min_price=&max_price=&sort=&page= */
    public function index(ProductIndexRequest $request, ProductCatalog $catalog): AnonymousResourceCollection
    {
        return ProductCardResource::collection($catalog->paginate($request->validated()));
    }

    /** GET /api/products/{slug}: product with all seller offers. */
    public function show(Product $product): ProductDetailResource
    {
        $product->load(['offers' => fn ($offers) => $offers
            ->with('seller')
            ->withCount(['digitalKeys as stock' => Offer::unsoldKeys()])]);

        return new ProductDetailResource($product);
    }
}
