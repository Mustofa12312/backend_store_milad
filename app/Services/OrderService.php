<?php

namespace App\Services;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CouponService $couponService,
        private readonly QrisService $qrisService,
    ) {}

    public function createGuestOrder(array $data, ?string $idempotencyKey = null): Order
    {
        if ($idempotencyKey && strlen($idempotencyKey) > 100) {
            $idempotencyKey = hash('sha256', $idempotencyKey);
        }

        try {
            return $this->placeGuestOrder($data, $idempotencyKey);
        } catch (UniqueConstraintViolationException $e) {
            // A simultaneous request with the same key won the race: return its order.
            $existing = $idempotencyKey
                ? Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->with(['items', 'payment', 'statusHistories'])
                    ->first()
                : null;

            return $existing ?? throw $e;
        }
    }

    private function placeGuestOrder(array $data, ?string $idempotencyKey): Order
    {
        if ($idempotencyKey) {
            $existing = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->with(['items', 'payment', 'statusHistories'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($data, $idempotencyKey) {
            if ($idempotencyKey) {
                $existing = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->with(['items', 'payment', 'statusHistories'])
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $mergedItems = [];
            foreach ($data['items'] as $rawItem) {
                $productId = (int) $rawItem['product_id'];
                $variantId = isset($rawItem['variant_id']) && $rawItem['variant_id'] ? (int) $rawItem['variant_id'] : null;
                $key = "{$productId}:".($variantId ?? '0');

                if (! isset($mergedItems[$key])) {
                    $mergedItems[$key] = [
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'quantity' => 0,
                    ];
                }
                $mergedItems[$key]['quantity'] += (int) $rawItem['quantity'];
            }

            ksort($mergedItems);

            $resolvedItems = [];
            $subtotal = 0.0;
            $pendingPreorderQty = [];

            foreach ($mergedItems as $entry) {
                $product = Product::query()
                    ->whereKey($entry['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => ['Salah satu produk yang dipilih sudah tidak tersedia atau nonaktif.'],
                    ]);
                }

                $variant = null;
                if ($entry['variant_id']) {
                    $variant = ProductVariant::query()
                        ->whereKey($entry['variant_id'])
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant || ! $variant->is_active) {
                        throw ValidationException::withMessages([
                            'items' => ["Varian produk untuk {$product->name} tidak valid atau nonaktif."],
                        ]);
                    }
                } elseif ($product->activeVariants()->exists()) {
                    throw ValidationException::withMessages([
                        'items' => ["Silakan pilih varian terlebih dahulu untuk produk {$product->name}."],
                    ]);
                }

                $available = $variant ? $variant->available_stock : $product->available_stock;
                $qty = (int) $entry['quantity'];
                $isPreorderItem = false;

                if ($product->isPreorderActiveFor($variant)) {
                    if ($product->preorder_quota !== null) {
                        $alreadyPending = $pendingPreorderQty[$product->id] ?? 0;
                        $remaining = max(0, (int) $product->preorder_quota - (int) $product->preorder_count - $alreadyPending);
                        if ($remaining < $qty) {
                            throw ValidationException::withMessages([
                                'items' => ["Kuota Pre-Order untuk {$product->name} tidak mencukupi. Tersisa {$remaining}."],
                            ]);
                        }
                    }
                    $pendingPreorderQty[$product->id] = ($pendingPreorderQty[$product->id] ?? 0) + $qty;
                    $isPreorderItem = true;
                } elseif ($available < $qty) {
                    $label = $variant ? "{$product->name} ({$variant->variant_value})" : $product->name;
                    throw ValidationException::withMessages([
                        'items' => ["Stok {$label} tidak mencukupi. Tersisa {$available}."],
                    ]);
                }

                $unitPrice = $product->effective_price + ($variant ? (float) $variant->price_adjustment : 0.0);
                $unitPrice = max(0.0, round($unitPrice, 2));
                $lineSubtotal = round($unitPrice * $qty, 2);
                $subtotal += $lineSubtotal;

                $resolvedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                    'is_preorder' => $isPreorderItem,
                    'preorder_estimate' => $isPreorderItem ? $product->preorder_estimate : null,
                ];
            }

            $coupon = null;
            $discountTotal = 0.0;
            if (! empty($data['coupon_code'])) {
                $coupon = $this->couponService->validateForSubtotal($data['coupon_code'], $subtotal, true);
                $discountTotal = $coupon->calculateDiscount($subtotal);
            }

            $fulfillment = FulfillmentMethod::from($data['fulfillment_method']);
            $shippingCost = $fulfillment === FulfillmentMethod::SHIPPING
                ? (float) Setting::getValue('shipping_flat_rate', 0)
                : 0.0;

            $grandTotal = max(0.0, round($subtotal - $discountTotal + $shippingCost, 2));
            $expiryHours = max(1, (int) Setting::getValue('payment_expiry_hours', 24));
            $normalizedPhone = PhoneNormalizer::normalize($data['customer']['phone']);

            $hasPreorder = collect($resolvedItems)->contains('is_preorder', true);
            $preorderEstimate = collect($resolvedItems)
                ->where('is_preorder', true)
                ->pluck('preorder_estimate')
                ->filter()
                ->unique()
                ->implode(' / ') ?: null;

            $order = Order::query()->create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'customer_name' => trim($data['customer']['name']),
                'customer_phone' => $normalizedPhone,
                'customer_email' => ! empty($data['customer']['email']) ? trim($data['customer']['email']) : null,
                'fulfillment_method' => $fulfillment,
                'shipping_address' => $fulfillment === FulfillmentMethod::SHIPPING ? trim((string) ($data['shipping_address'] ?? '')) : null,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'order_status' => OrderStatus::PENDING_PAYMENT,
                'payment_status' => PaymentStatus::UNPAID,
                'is_preorder' => $hasPreorder,
                'preorder_estimate' => $preorderEstimate,
                'notes' => ! empty($data['notes']) ? trim($data['notes']) : null,
                'idempotency_key' => $idempotencyKey,
                'expires_at' => now()->addHours($expiryHours),
            ]);

            foreach ($resolvedItems as $resolved) {
                /** @var Product $product */
                $product = $resolved['product'];
                /** @var ?ProductVariant $variant */
                $variant = $resolved['variant'];

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'variant_snapshot' => $variant ? [$variant->variant_name => $variant->variant_value] : null,
                    'price' => $resolved['unit_price'],
                    'quantity' => $resolved['quantity'],
                    'subtotal' => $resolved['line_subtotal'],
                    'is_preorder' => (bool) ($resolved['is_preorder'] ?? false),
                    'preorder_estimate' => $resolved['preorder_estimate'] ?? null,
                ]);
            }

            $this->inventoryService->reserveForOrder($order, $resolvedItems);

            if ($coupon) {
                $coupon->increment('used_count');
                CouponUsage::query()->create([
                    'coupon_id' => $coupon->id,
                    'order_id' => $order->id,
                    'discount_amount' => $discountTotal,
                ]);
            }

            $paymentMethod = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::BANK_TRANSFER->value);
            if (
                $paymentMethod === PaymentMethod::WHATSAPP
                && ! filter_var(Setting::getValue('whatsapp_checkout_enabled', '1'), FILTER_VALIDATE_BOOLEAN)
            ) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Pembelian melalui WhatsApp sedang dinonaktifkan sementara oleh pengelola toko.'],
                ]);
            }
            if ($paymentMethod === PaymentMethod::QRIS && ! $this->qrisService->isEnabled()) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Pembayaran QRIS sedang tidak tersedia. Silakan pilih metode pembayaran lain.'],
                ]);
            }
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'payment_method' => $paymentMethod,
                'amount' => $grandTotal,
                'status' => PaymentStatus::UNPAID,
            ]);

            PaymentLog::query()->create([
                'payment_id' => $payment->id,
                'action' => 'CREATED',
                'status' => PaymentStatus::UNPAID->value,
                'note' => "Tagihan dibuat dengan metode {$paymentMethod->label()}.",
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'description' => $hasPreorder
                    ? 'Pesanan Pre-Order berhasil dibuat. Menunggu pembayaran dari pembeli.'
                    : 'Pesanan berhasil dibuat. Menunggu pembayaran dari pembeli.',
            ]);

            return $order->load(['items', 'payment', 'statusHistories']);
        });
    }

    public function updateStatus(
        Order $order,
        OrderStatus $newStatus,
        ?string $description = null,
        ?User $actor = null,
        array $shippingMeta = []
    ): Order {
        return DB::transaction(function () use ($order, $newStatus, $description, $actor, $shippingMeta) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (
                in_array($lockedOrder->order_status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true)
                && ! in_array($newStatus, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => ['Pesanan yang sudah dibatalkan atau kedaluwarsa tidak dapat diaktifkan kembali karena stok/kuota telah dilepas.'],
                ]);
            }

            if (
                in_array($newStatus, [
                    OrderStatus::PROCESSING,
                    OrderStatus::READY_FOR_PICKUP,
                    OrderStatus::SHIPPED,
                    OrderStatus::COMPLETED,
                ], true)
                && $lockedOrder->payment_status !== PaymentStatus::PAID
            ) {
                throw ValidationException::withMessages([
                    'status' => ['Pembayaran pesanan belum berstatus Lunas. Verifikasi pembayaran terlebih dahulu sebelum memproses atau mengirim pesanan.'],
                ]);
            }

            if (
                $lockedOrder->payment_status === PaymentStatus::PAID
                && in_array($newStatus, [
                    OrderStatus::PENDING_PAYMENT,
                    OrderStatus::WAITING_VERIFICATION,
                    OrderStatus::EXPIRED,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => ['Pesanan yang sudah lunas tidak dapat dikembalikan ke status menunggu pembayaran atau kedaluwarsa.'],
                ]);
            }

            if (in_array($newStatus, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true)) {
                $this->inventoryService->releaseForOrder(
                    $lockedOrder,
                    $actor,
                    $description ?: "Status pesanan diubah ke {$newStatus->label()}"
                );
                $this->couponService->releaseForOrder($lockedOrder);

                if ($lockedOrder->payment_status !== PaymentStatus::PAID) {
                    $newPaymentStatus = $newStatus === OrderStatus::EXPIRED
                        ? PaymentStatus::EXPIRED
                        : PaymentStatus::UNPAID;

                    $lockedOrder->payment_status = $newPaymentStatus;
                    if ($lockedOrder->payment) {
                        $lockedOrder->payment->update(['status' => $newPaymentStatus]);
                    }
                }
            }

            $lockedOrder->order_status = $newStatus;
            if (! empty($shippingMeta['tracking_number'])) {
                $lockedOrder->tracking_number = $shippingMeta['tracking_number'];
            }
            if (! empty($shippingMeta['shipping_courier'])) {
                $lockedOrder->shipping_courier = $shippingMeta['shipping_courier'];
            }
            $lockedOrder->save();

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => $newStatus,
                'description' => $description ?: "Status pesanan diperbarui menjadi {$newStatus->label()}.",
                'changed_by' => $actor?->id,
            ]);

            return $lockedOrder->fresh(['items', 'payment', 'statusHistories']);
        });
    }

    public function expireOverdueOrders(): int
    {
        $overdueIds = Order::query()
            ->where('order_status', OrderStatus::PENDING_PAYMENT)
            ->whereIn('payment_status', [PaymentStatus::UNPAID, PaymentStatus::REJECTED])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('id');

        $count = 0;
        foreach ($overdueIds as $orderId) {
            if ($this->expireIfStillOverdue($orderId)) {
                $count++;
            }
        }

        return $count;
    }

    /** Re-checks under lock, because the buyer may have uploaded a proof in the meantime. */
    private function expireIfStillOverdue(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();

            if (
                ! $order
                || $order->order_status !== OrderStatus::PENDING_PAYMENT
                || ! in_array($order->payment_status, [PaymentStatus::UNPAID, PaymentStatus::REJECTED], true)
                || ! $order->expires_at?->isPast()
            ) {
                return false;
            }

            $this->updateStatus(
                $order,
                OrderStatus::EXPIRED,
                'Batas waktu pembayaran telah berakhir. Stok reservasi dilepas otomatis.'
            );

            return true;
        });
    }

    private function generateUniqueOrderNumber(): string
    {
        $datePrefix = now()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('ymd');

        do {
            $code = 'PNY-'.$datePrefix.'-'.strtoupper(Str::random(5));
        } while (Order::query()->where('order_number', $code)->exists());

        return $code;
    }
}
