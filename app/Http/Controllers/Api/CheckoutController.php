<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    /** POST /api/checkout (authenticated): simulated payment + key delivery. */
    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $order = $checkout->placeOrder(
            $request->user(),
            $request->validated('items'),
            $request->validated('expected_total_cents'),
        );

        $order->load(['items.offer.product', 'items.offer.seller', 'items.digitalKey']);

        return (new OrderResource($order))->withKeys()->response()->setStatusCode(201);
    }
}
