<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCouponController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Coupon::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['required', 'numeric', 'min:1'],
            'minimum_purchase' => ['required', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
        ]);

        $this->assertConsistent($validated);

        $validated['code'] = strtoupper(trim($validated['code']));
        $coupon = Coupon::query()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil dibuat.',
            'data' => $coupon,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $coupon = Coupon::query()->findOrFail($id);

        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', "unique:coupons,code,{$coupon->id}"],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['sometimes', Rule::enum(DiscountType::class)],
            'discount_value' => ['sometimes', 'numeric', 'min:1'],
            'minimum_purchase' => ['sometimes', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['sometimes', 'date'],
            'expires_at' => ['sometimes', 'date'],
            'is_active' => ['boolean'],
        ]);

        $this->assertConsistent(array_merge(
            ['discount_type' => $coupon->discount_type->value],
            $coupon->only(['discount_value', 'starts_at', 'expires_at']),
            $validated
        ));

        if (! empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        $coupon->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil diperbarui.',
            'data' => $coupon->fresh(),
        ]);
    }

    private function assertConsistent(array $data): void
    {
        if ($data['discount_type'] === DiscountType::PERCENTAGE->value && (float) $data['discount_value'] > 100) {
            throw ValidationException::withMessages([
                'discount_value' => ['Diskon persentase tidak boleh lebih dari 100%.'],
            ]);
        }

        if (
            ! empty($data['starts_at'])
            && ! empty($data['expires_at'])
            && Carbon::parse($data['expires_at'])->lessThanOrEqualTo(Carbon::parse($data['starts_at']))
        ) {
            throw ValidationException::withMessages([
                'expires_at' => ['Waktu berakhir voucher harus setelah waktu mulai.'],
            ]);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        Coupon::query()->findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil dihapus.',
        ]);
    }
}
