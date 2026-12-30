<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'superadmin@panyeppen.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::SUPER_ADMIN,
                'is_active' => true,
            ]
        );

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
            ['key' => 'qris_merchant_name', 'value' => '', 'group' => 'payment'],
            ['key' => 'qris_image_path', 'value' => '', 'group' => 'payment'],
            ['key' => 'po_default_dp_percentage', 'value' => '50', 'group' => 'procurement'],
            ['key' => 'po_terms', 'value' => '', 'group' => 'procurement'],
        ];

        foreach ($settings as $setting) {
            Setting::setValue($setting['key'], $setting['value'], $setting['group']);
        }
    }
}
