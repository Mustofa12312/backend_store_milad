<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /** Give the voucher quota back when an order is cancelled or expires. */
    public function releaseForOrder(Order $order): void
    {
        $usage = CouponUsage::query()->where('order_id', $order->id)->lockForUpdate()->first();
        if (! $usage) {
            return;
        }

        $coupon = Coupon::query()->whereKey($usage->coupon_id)->lockForUpdate()->first();
        $coupon?->update(['used_count' => max(0, (int) $coupon->used_count - 1)]);

        $usage->delete();
    }

    public function validateForSubtotal(string $code, float $subtotal, bool $lockForUpdate = false): Coupon
    {
        $normalizedCode = strtoupper(trim($code));

        $query = Coupon::query()->where('code', $normalizedCode);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $coupon = $query->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Kode voucher tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        $now = now();
        if ($coupon->starts_at && $now->lt($coupon->starts_at)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Kode voucher belum memasuki masa berlaku.'],
            ]);
        }

        if ($coupon->expires_at && $now->gt($coupon->expires_at)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Kode voucher telah kedaluwarsa.'],
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Kuota penggunaan kode voucher telah habis.'],
            ]);
        }

        if ($subtotal < (float) $coupon->minimum_purchase) {
            $min = number_format((float) $coupon->minimum_purchase, 0, ',', '.');
            throw ValidationException::withMessages([
                'coupon_code' => ["Minimum pembelian untuk voucher ini adalah Rp {$min}."],
            ]);
        }

        return $coupon;
    }
}
