<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Never overwrite an existing account or setting: this seeder also runs on production deploys.
        if (! User::query()->where('email', 'superadmin@panyeppen.com')->exists()) {
            $password = config('app.seed_admin_password')
                ?: (app()->isProduction() ? Str::password(20) : 'Password123!');

            User::query()->create([
                'name' => 'Super Admin',
                'email' => 'superadmin@panyeppen.com',
                'password' => Hash::make($password),
                'role' => UserRole::SUPER_ADMIN,
                'is_active' => true,
            ]);

            if (app()->isProduction() && ! config('app.seed_admin_password')) {
                $this->command?->warn("Password awal superadmin@panyeppen.com: {$password} (simpan lalu segera ganti)");
            }
        }

        $settings = [
            ['key' => 'store_name', 'value' => 'Panyeppen Heritage Store', 'group' => 'general'],
            ['key' => 'store_tagline', 'value' => 'Celebrating Two Centuries of Heritage.', 'group' => 'general'],
            ['key' => 'store_whatsapp', 'value' => '', 'group' => 'general'],
            ['key' => 'store_email', 'value' => '', 'group' => 'general'],
            ['key' => 'store_address', 'value' => '', 'group' => 'general'],
            ['key' => 'pickup_location_info', 'value' => '', 'group' => 'fulfillment'],
            ['key' => 'shipping_flat_rate', 'value' => '0', 'group' => 'fulfillment'],
            ['key' => 'order_tracking_enabled', 'value' => '1', 'group' => 'general'],
            ['key' => 'promo_banner_enabled', 'value' => '0', 'group' => 'general'],
            ['key' => 'promo_banner_label', 'value' => '', 'group' => 'general'],
            ['key' => 'promo_banner_text', 'value' => '', 'group' => 'general'],
            ['key' => 'whatsapp_checkout_enabled', 'value' => '1', 'group' => 'payment'],
            ['key' => 'payment_expiry_hours', 'value' => '24', 'group' => 'payment'],
            ['key' => 'bank_accounts', 'value' => '[]', 'group' => 'payment'],
            ['key' => 'qris_merchant_name', 'value' => 'Milad 2 Abad Panyeppen, P', 'group' => 'payment'],
            ['key' => 'qris_image_path', 'value' => 'payment/qris-milad-2-abad.jpeg', 'group' => 'payment'],
            ['key' => 'qris_payload', 'value' => '00020101021126570011ID.DANA.WWW011893600915303854659902090385465990303UMI51440014ID.CO.QRIS.WWW0215ID10266783168720303UMI5204561153033605802ID5925Milad 2 Abad Panyeppen, P6009Pamekasan6105693546304CCAE', 'group' => 'payment'],
            ['key' => 'qris_enabled', 'value' => '1', 'group' => 'payment'],
            ['key' => 'po_default_dp_percentage', 'value' => '50', 'group' => 'procurement'],
            ['key' => 'po_terms', 'value' => '', 'group' => 'procurement'],
        ];

        $qrisSource = public_path('images/qris-milad-2-abad.jpeg');
        if (file_exists($qrisSource) && Storage::disk('public')->missing('payment/qris-milad-2-abad.jpeg')) {
            Storage::disk('public')->put('payment/qris-milad-2-abad.jpeg', (string) file_get_contents($qrisSource));
        }

        foreach ($settings as $setting) {
            Setting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
