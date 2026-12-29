<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AdminSettingController extends Controller
{
    public function index(): JsonResponse
    {
        $keys = [
            'store_name',
            'store_tagline',
            'store_whatsapp',
            'store_email',
            'store_address',
            'pickup_location_info',
            'shipping_flat_rate',
            'payment_expiry_hours',
            'qris_merchant_name',
            'bank_accounts',
            'po_default_dp_percentage',
            'po_terms',
        ];

        $data = [];
        foreach ($keys as $key) {
            $data[$key] = Setting::getValue($key, '');
        }
        $qrisPath = Setting::getValue('qris_image_path');
        $data['qris_image_url'] = $qrisPath ? Storage::disk('public')->url($qrisPath) : null;

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_whatsapp' => ['required', 'string', 'max:30'],
            'store_email' => ['nullable', 'email', 'max:150'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'pickup_location_info' => ['nullable', 'string', 'max:500'],
            'shipping_flat_rate' => ['required', 'numeric', 'min:0'],
            'payment_expiry_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'qris_merchant_name' => ['nullable', 'string', 'max:180'],
            'bank_accounts' => ['required', 'string'],
            'po_default_dp_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
            'po_terms' => ['nullable', 'string', 'max:1000'],
        ]);

        $groups = [
            'store_name' => 'general',
            'store_tagline' => 'general',
            'store_whatsapp' => 'general',
            'store_email' => 'general',
            'store_address' => 'general',
            'pickup_location_info' => 'fulfillment',
            'shipping_flat_rate' => 'fulfillment',
            'payment_expiry_hours' => 'payment',
            'qris_merchant_name' => 'payment',
            'bank_accounts' => 'payment',
            'po_default_dp_percentage' => 'procurement',
            'po_terms' => 'procurement',
        ];

        foreach ($validated as $key => $value) {
            Setting::setValue($key, (string) ($value ?? ''), $groups[$key] ?? 'general');
        }

        Cache::forget('public_store_config');

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan toko & pengadaan PO berhasil disimpan.',
        ]);
    }

    public function uploadQrisImage(Request $request): JsonResponse
    {
        $request->validate([
            'qris_image' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,svg',
                'mimetypes:image/jpeg,image/png,image/webp,image/svg+xml',
                'max:5120',
            ],
        ]);

        $path = $request->file('qris_image')->store('payment', 'public');
        Setting::setValue('qris_image_path', $path, 'payment');
        Cache::forget('public_store_config');

        return response()->json([
            'success' => true,
            'message' => 'Gambar QRIS berhasil diperbarui.',
            'data' => [
                'qris_image_path' => $path,
                'qris_image_url' => Storage::disk('public')->url($path),
            ],
        ]);
    }
}
