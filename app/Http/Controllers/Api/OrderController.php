<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    private const RELATIONS = ['items.offer.product', 'items.offer.seller', 'items.digitalKey'];

    /** GET /api/orders: the current user's order history (keys are not included in the list). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()->orders()->with(self::RELATIONS)->latest()->latest('id')->get();

        return OrderResource::collection($orders);
    }

    /** GET /api/orders/{order}: one order including its keys; 403 unless it belongs to the user. */
    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return (new OrderResource($order->load(self::RELATIONS)))->withKeys();
    }
}
