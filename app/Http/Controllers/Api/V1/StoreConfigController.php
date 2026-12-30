<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\QrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class StoreConfigController extends Controller
{
    public function __invoke(QrisService $qris): JsonResponse
    {
        $config = Cache::remember('public_store_config', 300, function () use ($qris) {
            $bankAccountsJson = Setting::getValue('bank_accounts', '[]');
            $bankAccounts = json_decode((string) $bankAccountsJson, true);

            return [
                'store_name' => Setting::getValue('store_name', 'Panyeppen Heritage Store'),
                'store_tagline' => Setting::getValue('store_tagline', 'Celebrating Two Centuries of Heritage.'),
                'store_whatsapp' => Setting::getValue('store_whatsapp', ''),
                'store_email' => Setting::getValue('store_email', ''),
                'store_address' => Setting::getValue('store_address', ''),
                'pickup_location_info' => Setting::getValue('pickup_location_info', ''),
                'shipping_flat_rate' => (float) Setting::getValue('shipping_flat_rate', 0),
                'payment_expiry_hours' => (int) Setting::getValue('payment_expiry_hours', 24),
                'order_tracking_enabled' => filter_var(Setting::getValue('order_tracking_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'whatsapp_checkout_enabled' => filter_var(Setting::getValue('whatsapp_checkout_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'promo_banner_enabled' => filter_var(Setting::getValue('promo_banner_enabled', '0'), FILTER_VALIDATE_BOOLEAN),
                'promo_banner_label' => Setting::getValue('promo_banner_label', ''),
                'promo_banner_text' => Setting::getValue('promo_banner_text', ''),
                'bank_accounts' => is_array($bankAccounts) ? $bankAccounts : [],
                'qris_merchant_name' => Setting::getValue('qris_merchant_name', ''),
                'qris_enabled' => $qris->isEnabled(),
                'qris_dynamic' => $qris->isDynamic(),
                'qris_image_url' => $qris->isEnabled() ? $qris->imageUrl() : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }
}
