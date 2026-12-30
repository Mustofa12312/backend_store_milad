<?php

namespace App\Http\Resources;

use App\Services\QrisService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderTrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tz = config('app.display_timezone', 'Asia/Jakarta');

        // Public tracking intentionally omits shipping_address and customer_email per PRD 6.7 & 12.2
        return [
            'order_number' => $this->order_number,
            'customer_name' => $this->customer_name,
            'fulfillment_method' => $this->fulfillment_method?->value,
            'fulfillment_label' => $this->fulfillment_method?->label(),
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'shipping_cost' => (float) $this->shipping_cost,
            'grand_total' => (float) $this->grand_total,
            'coupon_code' => $this->coupon_code,
            'order_status' => $this->order_status?->value,
            'order_status_label' => $this->order_status?->label(),
            'payment_status' => $this->payment_status?->value,
            'payment_status_label' => $this->payment_status?->label(),
            'is_preorder' => (bool) $this->is_preorder,
            'preorder_estimate' => $this->preorder_estimate,
            'shipping_courier' => $this->shipping_courier,
            'tracking_number' => $this->tracking_number,
            'expires_at' => $this->expires_at?->timezone($tz)->toIso8601String(),
            'created_at' => $this->created_at?->timezone($tz)->toIso8601String(),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? [
                'payment_method' => $this->payment->payment_method?->value,
                'payment_method_label' => $this->payment->payment_method?->label(),
                'amount' => (float) $this->payment->amount,
                'status' => $this->payment->status?->value,
                'status_label' => $this->payment->status?->label(),
                'has_proof' => (bool) $this->payment->proof_path,
                'rejection_reason' => $this->payment->rejection_reason,
                'verified_at' => $this->payment->verified_at?->timezone($tz)->toIso8601String(),
            ] : null),
            // Null unless this order can be paid with a dynamic QRIS right now.
            'qris' => app(QrisService::class)->forOrder($this->resource),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'variant_snapshot' => $item->variant_snapshot,
                'price' => (float) $item->price,
                'quantity' => $item->quantity,
                'subtotal' => (float) $item->subtotal,
                'is_preorder' => (bool) $item->is_preorder,
                'preorder_estimate' => $item->preorder_estimate,
            ])),
            'status_histories' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($history) => [
                'status' => $history->status?->value ?? $history->status,
                'status_label' => $history->status?->label() ?? $history->status,
                'description' => $history->description,
                'created_at' => $history->created_at?->timezone($tz)->toIso8601String(),
            ])),
        ];
    }
}
