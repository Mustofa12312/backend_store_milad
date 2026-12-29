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
            'order_tracking_enabled',
            'whatsapp_checkout_enabled',
            'promo_banner_enabled',
            'promo_banner_label',
            'promo_banner_text',
            'qris_merchant_name',
            'bank_accounts',
            'po_default_dp_percentage',
            'po_terms',
        ];

        $data = [];
        foreach ($keys as $key) {
            $data[$key] = Setting::getValue($key, '');
        }
        $data['order_tracking_enabled'] = filter_var(
            Setting::getValue('order_tracking_enabled', '1'),
            FILTER_VALIDATE_BOOLEAN
        );
        $data['whatsapp_checkout_enabled'] = filter_var(
            Setting::getValue('whatsapp_checkout_enabled', '1'),
            FILTER_VALIDATE_BOOLEAN
        );
        $data['promo_banner_enabled'] = filter_var(
            Setting::getValue('promo_banner_enabled', '1'),
            FILTER_VALIDATE_BOOLEAN
        );
        if ($data['promo_banner_label'] === '') {
            $data['promo_banner_label'] = 'MILAD 2 ABAD (1826–2026)';
        }
        if ($data['promo_banner_text'] === '') {
            $data['promo_banner_text'] = 'Gunakan kode MILAD2ABAD saat checkout untuk diskon 10%';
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
            'store_name' => ['sometimes', 'required', 'string', 'max:150'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_whatsapp' => ['sometimes', 'required', 'string', 'max:30'],
            'store_email' => ['nullable', 'email', 'max:150'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'pickup_location_info' => ['nullable', 'string', 'max:500'],
            'shipping_flat_rate' => ['sometimes', 'required', 'numeric', 'min:0'],
            'payment_expiry_hours' => ['sometimes', 'required', 'integer', 'min:1', 'max:168'],
            'order_tracking_enabled' => ['sometimes', 'boolean'],
            'whatsapp_checkout_enabled' => ['sometimes', 'boolean'],
            'promo_banner_enabled' => ['sometimes', 'boolean'],
            'promo_banner_label' => ['nullable', 'string', 'max:100'],
            'promo_banner_text' => ['nullable', 'string', 'max:255'],
            'qris_merchant_name' => ['nullable', 'string', 'max:180'],
            'bank_accounts' => ['sometimes', 'required', 'string'],
            'po_default_dp_percentage' => ['sometimes', 'required', 'numeric', 'min:1', 'max:100'],
            'po_terms' => ['nullable', 'string', 'max:1000'],
        ]);

        $groups = [
            'store_name' => 'general',
            'store_tagline' => 'general',
            'store_whatsapp' => 'general',
            'store_email' => 'general',
            'store_address' => 'general',
            'order_tracking_enabled' => 'general',
            'promo_banner_enabled' => 'general',
            'promo_banner_label' => 'general',
            'promo_banner_text' => 'general',
            'whatsapp_checkout_enabled' => 'payment',
            'pickup_location_info' => 'fulfillment',
            'shipping_flat_rate' => 'fulfillment',
            'payment_expiry_hours' => 'payment',
            'qris_merchant_name' => 'payment',
            'bank_accounts' => 'payment',
            'po_default_dp_percentage' => 'procurement',
            'po_terms' => 'procurement',
        ];

        foreach ($validated as $key => $value) {
            $storedValue = in_array($key, ['order_tracking_enabled', 'whatsapp_checkout_enabled', 'promo_banner_enabled'], true)
                ? ($value ? '1' : '0')
                : (string) ($value ?? '');
            Setting::setValue($key, $storedValue, $groups[$key] ?? 'general');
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
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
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
