<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderTrackingResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, OrderService $orderService): JsonResponse
    {
        $idempotencyKey = $request->header('X-Idempotency-Key') ?: $request->input('idempotency_key');
        $order = $orderService->createGuestOrder($request->validated(), $idempotencyKey);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat',
            'data' => [
                'order_number' => $order->order_number,
                'grand_total' => (float) $order->grand_total,
                'payment_status' => $order->payment_status->value,
                'order_status' => $order->order_status->value,
                'is_preorder' => (bool) $order->is_preorder,
                'preorder_estimate' => $order->preorder_estimate,
                'order' => new OrderTrackingResource($order),
            ],
        ], 201);
    }
}
