<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAndSettingSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'email' => 'superadmin@panyeppen.com',
                'name' => 'Ketua Panitia Milad',
                'role' => UserRole::SUPER_ADMIN,
                'is_active' => true,
            ],
            [
                'email' => 'produk@panyeppen.com',
                'name' => 'Admin Produk & Gudang',
                'role' => UserRole::ADMIN_PRODUK,
                'is_active' => true,
            ],
            [
                'email' => 'pesanan@panyeppen.com',
                'name' => 'Admin Pesanan & Pengiriman',
                'role' => UserRole::ADMIN_PESANAN,
                'is_active' => true,
            ],
            [
                'email' => 'keuangan@panyeppen.com',
                'name' => 'Admin Verifikasi Keuangan',
                'role' => UserRole::ADMIN_KEUANGAN,
                'is_active' => true,
            ],
            [
                'email' => 'staf.nonaktif@panyeppen.com',
                'name' => 'Staf Magang Panitia (Nonaktif)',
                'role' => UserRole::ADMIN_PRODUK,
                'is_active' => false,
            ],
        ];

        $defaultPassword = Hash::make('Password123!');

        foreach ($users as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => $defaultPassword,
                    'role' => $userData['role'],
                    'is_active' => $userData['is_active'],
                ]
            );
        }

        $qrisPath = HeritageAssetGenerator::generateQrisImage();

        $settings = [
            ['key' => 'store_name', 'value' => 'Panyeppen Heritage Store', 'group' => 'general'],
            ['key' => 'store_tagline', 'value' => 'Celebrating Two Centuries of Heritage.', 'group' => 'general'],
            ['key' => 'store_whatsapp', 'value' => '6281234567890', 'group' => 'general'],
            ['key' => 'store_email', 'value' => 'store@panyeppen.com', 'group' => 'general'],
            ['key' => 'store_address', 'value' => 'Komplek Pondok Pesantren Miftahul Ulum Panyeppen, Potoan Laok, Palengaan, Pamekasan, Madura 69362', 'group' => 'general'],
            ['key' => 'pickup_location_info', 'value' => 'Stand Resmi Suvenir Milad 2 Abad — Halaman Gedung Utama PP. Panyeppen (08.00 – 20.00 WIB)', 'group' => 'fulfillment'],
            ['key' => 'shipping_flat_rate', 'value' => '25000', 'group' => 'fulfillment'],
            ['key' => 'order_tracking_enabled', 'value' => '1', 'group' => 'general'],
            ['key' => 'promo_banner_enabled', 'value' => '1', 'group' => 'general'],
            ['key' => 'promo_banner_label', 'value' => 'MILAD 2 ABAD (1826–2026)', 'group' => 'general'],
            ['key' => 'promo_banner_text', 'value' => 'Gunakan kode MILAD2ABAD saat checkout untuk diskon 10%', 'group' => 'general'],
            ['key' => 'whatsapp_checkout_enabled', 'value' => '1', 'group' => 'payment'],
            ['key' => 'payment_expiry_hours', 'value' => '24', 'group' => 'payment'],
            ['key' => 'bank_accounts', 'value' => json_encode([
                [
                    'bank_name' => 'Bank Syariah Indonesia (BSI)',
                    'account_number' => '7200200186',
                    'account_holder' => 'Panitia Milad 2 Abad PP. Panyeppen',
                ],
                [
                    'bank_name' => 'Bank Mandiri',
                    'account_number' => '1400020261826',
                    'account_holder' => 'Yayasan PP. Miftahul Ulum Panyeppen',
                ],
            ]), 'group' => 'payment'],
            ['key' => 'qris_merchant_name', 'value' => 'Panyeppen Heritage Store (NMID: ID1026000200200)', 'group' => 'payment'],
            ['key' => 'qris_image_path', 'value' => $qrisPath, 'group' => 'payment'],
            ['key' => 'po_default_dp_percentage', 'value' => '50', 'group' => 'procurement'],
            ['key' => 'po_terms', 'value' => 'Barang dikirim sesuai spesifikasi dan jumlah PO, pelunasan dilakukan setelah serah terima barang.', 'group' => 'procurement'],
        ];

        foreach ($settings as $setting) {
            Setting::setValue($setting['key'], $setting['value'], $setting['group']);
        }
    }
}
