<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\QrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AdminSettingController extends Controller
{
    public function index(QrisService $qris): JsonResponse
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
            Setting::getValue('promo_banner_enabled', '0'),
            FILTER_VALIDATE_BOOLEAN
        );
        $data = array_merge($data, $qris->adminState());

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function update(Request $request, QrisService $qris): JsonResponse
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
            'qris_enabled' => ['sometimes', 'boolean'],
            'promo_banner_enabled' => ['sometimes', 'boolean'],
            'promo_banner_label' => ['nullable', 'string', 'max:100'],
            'promo_banner_text' => ['nullable', 'string', 'max:255'],
            'qris_merchant_name' => ['nullable', 'string', 'max:180'],
            'bank_accounts' => ['sometimes', 'required', 'json'],
            'po_default_dp_percentage' => ['sometimes', 'required', 'numeric', 'min:1', 'max:100'],
            'po_terms' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['qris_enabled']) && ! $qris->isConfigured()) {
            throw ValidationException::withMessages([
                'qris_enabled' => ['Unggah gambar QRIS terlebih dahulu sebelum mengaktifkannya.'],
            ]);
        }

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
            'qris_enabled' => 'payment',
            'qris_merchant_name' => 'payment',
            'bank_accounts' => 'payment',
            'po_default_dp_percentage' => 'procurement',
            'po_terms' => 'procurement',
        ];

        foreach ($validated as $key => $value) {
            $storedValue = in_array($key, ['order_tracking_enabled', 'whatsapp_checkout_enabled', 'qris_enabled', 'promo_banner_enabled'], true)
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

    public function uploadQrisImage(Request $request, QrisService $qris): JsonResponse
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

        $file = $request->file('qris_image');
        $payload = $qris->decodeImage($file->getRealPath());

        if ($payload !== null) {
            $this->savePayloadOrFail($qris, $payload, 'qris_image');
        } else {
            // Never keep the previous code: buyers would keep paying the old account.
            Setting::setValue('qris_payload', '', 'payment');
        }

        Setting::setValue('qris_image_path', $file->store('payment', 'public'), 'payment');
        Cache::forget('public_store_config');

        return response()->json([
            'success' => true,
            'message' => $payload !== null
                ? 'QRIS terbaca. Nominal akan otomatis mengikuti total pesanan.'
                : 'Gambar QRIS tersimpan, tetapi kodenya tidak terbaca sehingga nominal belum otomatis. Unggah gambar yang lebih jelas atau tempel teks kode QRIS.',
            'data' => [
                'qris_image_path' => Setting::getValue('qris_image_path'),
                ...$qris->adminState(),
            ],
        ]);
    }

    /** Fallback for images that cannot be decoded: the admin pastes the QR text. */
    public function saveQrisPayload(Request $request, QrisService $qris): JsonResponse
    {
        $validated = $request->validate([
            'qris_payload' => ['required', 'string', 'max:1000'],
        ]);

        $this->savePayloadOrFail($qris, trim($validated['qris_payload']), 'qris_payload');
        Cache::forget('public_store_config');

        return response()->json([
            'success' => true,
            'message' => 'Kode QRIS tersimpan. Nominal akan otomatis mengikuti total pesanan.',
            'data' => $qris->adminState(),
        ]);
    }

    private function savePayloadOrFail(QrisService $qris, string $payload, string $field): void
    {
        try {
            $qris->savePayload($payload);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([$field => [$e->getMessage()]]);
        }
    }
}
