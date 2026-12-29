<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ValidateCouponRequest;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    public function validateCode(ValidateCouponRequest $request, CouponService $couponService): JsonResponse
    {
        $validated = $request->validated();
        $subtotal = (float) $validated['subtotal'];
        $coupon = $couponService->validateForSubtotal($validated['code'], $subtotal);
        $discountAmount = $coupon->calculateDiscount($subtotal);

        return response()->json([
            'success' => true,
            'message' => 'Kode voucher berhasil diterapkan.',
            'data' => [
                'code' => $coupon->code,
                'description' => $coupon->description,
                'discount_type' => $coupon->discount_type->value,
                'discount_value' => (float) $coupon->discount_value,
                'discount_amount' => $discountAmount,
                'final_subtotal' => max(0, round($subtotal - $discountAmount, 2)),
            ],
        ]);
    }
}
