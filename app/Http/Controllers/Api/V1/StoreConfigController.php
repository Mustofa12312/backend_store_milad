<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class StoreConfigController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $config = Cache::remember('public_store_config', 300, function () {
            $qrisPath = Setting::getValue('qris_image_path');
            $bankAccountsJson = Setting::getValue('bank_accounts', '[]');
            $bankAccounts = json_decode((string) $bankAccountsJson, true);

            return [
                'store_name' => Setting::getValue('store_name', 'Panyeppen Heritage Store'),
                'store_tagline' => Setting::getValue('store_tagline', 'Celebrating Two Centuries of Heritage.'),
                'store_whatsapp' => Setting::getValue('store_whatsapp', '6281234567890'),
                'store_email' => Setting::getValue('store_email', 'store@panyeppen.com'),
                'store_address' => Setting::getValue('store_address', ''),
                'pickup_location_info' => Setting::getValue('pickup_location_info', ''),
                'shipping_flat_rate' => (float) Setting::getValue('shipping_flat_rate', 25000),
                'payment_expiry_hours' => (int) Setting::getValue('payment_expiry_hours', 24),
                'order_tracking_enabled' => filter_var(Setting::getValue('order_tracking_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'whatsapp_checkout_enabled' => filter_var(Setting::getValue('whatsapp_checkout_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'promo_banner_enabled' => filter_var(Setting::getValue('promo_banner_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'promo_banner_label' => Setting::getValue('promo_banner_label', 'MILAD 2 ABAD (1826–2026)'),
                'promo_banner_text' => Setting::getValue('promo_banner_text', 'Gunakan kode MILAD2ABAD saat checkout untuk diskon 10%'),
                'bank_accounts' => is_array($bankAccounts) ? $bankAccounts : [],
                'qris_merchant_name' => Setting::getValue('qris_merchant_name', 'Panyeppen Heritage Store'),
                'qris_image_url' => $qrisPath ? Storage::disk('public')->url($qrisPath) : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }
}
