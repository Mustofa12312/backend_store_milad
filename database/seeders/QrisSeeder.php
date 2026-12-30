<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\QrisService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class QrisSeeder extends Seeder
{
    private const FALLBACK_STATIC_PAYLOAD = '00020101021126570011ID.DANA.WWW011893600915303854659902090385465990303UMI51440014ID.CO.QRIS.WWW0215ID10266783168720303UMI5204561153033605802ID5925Milad 2 Abad Panyeppen, P6009Pamekasan6105693546304CCAE';

    public function run(QrisService $qris): void
    {
        $sourcePath = public_path('images/qris-milad-2-abad.jpeg');
        $storagePath = 'payment/qris-milad-2-abad.jpeg';

        if (file_exists($sourcePath)) {
            Storage::disk('public')->put($storagePath, (string) file_get_contents($sourcePath));
            Setting::setValue('qris_image_path', $storagePath, 'payment');
        }

        $decoded = file_exists($sourcePath) ? $qris->decodeImage($sourcePath) : null;
        $payload = $decoded ?: self::FALLBACK_STATIC_PAYLOAD;

        $qris->savePayload($payload);
        Setting::setValue('qris_enabled', '1', 'payment');
        Cache::forget('public_store_config');
    }
}
