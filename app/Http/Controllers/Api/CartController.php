<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Services\CartPricer;

class CartController extends Controller
{
    /**
     * POST /api/cart/validate
     * The cart lives in the browser (localStorage) as offer ids + quantities. This endpoint
     * returns the real, current prices and availability for those offers.
     */
    /** @return array{lines: list<array<string, mixed>>, total_cents: int, can_checkout: bool} */
    public function validate(CartRequest $request, CartPricer $pricer): array
    {
        return $pricer->price($request->validated('items'));
    }
}
