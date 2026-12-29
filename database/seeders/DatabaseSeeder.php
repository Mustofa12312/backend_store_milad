<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\FulfillmentMethod;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderPayment;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'superadmin@panyeppen.com'],
            [
                'name' => 'Ketua Panitia Milad',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'produk@panyeppen.com'],
            [
                'name' => 'Admin Produk & Gudang',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::ADMIN_PRODUK,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'pesanan@panyeppen.com'],
            [
                'name' => 'Admin Pesanan & Pengiriman',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::ADMIN_PESANAN,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'keuangan@panyeppen.com'],
            [
                'name' => 'Admin Verifikasi Keuangan',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::ADMIN_KEUANGAN,
                'is_active' => true,
            ]
        );

        $qrisPath = HeritageAssetGenerator::generateQrisImage();

        $settings = [
            ['key' => 'store_name', 'value' => 'Panyeppen Heritage Store', 'group' => 'general'],
            ['key' => 'store_tagline', 'value' => 'Celebrating Two Centuries of Heritage.', 'group' => 'general'],
            ['key' => 'store_whatsapp', 'value' => '6281234567890', 'group' => 'general'],
            ['key' => 'store_email', 'value' => 'store@panyeppen.com', 'group' => 'general'],
            ['key' => 'store_address', 'value' => 'Komplek Pondok Pesantren Miftahul Ulum Panyeppen, Potoan Laok, Palengaan, Pamekasan, Madura 69362', 'group' => 'general'],
            ['key' => 'pickup_location_info', 'value' => 'Stand Resmi Suvenir Milad 2 Abad — Halaman Gedung Utama PP. Panyeppen (08.00 – 20.00 WIB)', 'group' => 'fulfillment'],
            ['key' => 'shipping_flat_rate', 'value' => '25000', 'group' => 'fulfillment'],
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

        $categoriesData = [
            ['name' => 'Busana & Peci Heritage', 'slug' => 'busana-peci', 'description' => 'Koleksi busana santri, baju koko, sarung tenun, dan peci eksklusif edisi Milad 2 Abad.', 'sort_order' => 1],
            ['name' => 'Kitab & Karya Tulis', 'slug' => 'kitab-karya', 'description' => 'Buku sejarah dua abad Panyeppen, biografi masayikh, dan cetakan kitab turats edisi khusus.', 'sort_order' => 2],
            ['name' => 'Aksesori & Pin Milad', 'slug' => 'aksesori-pin', 'description' => 'Pin kuningan berlapis emas, gantungan kunci, tasbih kayu cendana, dan tumbler edisi 2 Abad.', 'sort_order' => 3],
            ['name' => 'Kaligrafi & Dekorasi', 'slug' => 'kaligrafi-dekorasi', 'description' => 'Plakat kayu jati, bingkai kaligrafi ukir, dan hiasan dinding bertema warisan pesantren.', 'sort_order' => 4],
            ['name' => 'Perlengkapan Ibadah', 'slug' => 'perlengkapan-ibadah', 'description' => 'Sajadah tenun premium, mukena bordir Panyeppen, dan set hadiah ibadah.', 'sort_order' => 5],
            ['name' => 'Paket Bundling Eksklusif', 'slug' => 'paket-bundling', 'description' => 'Paket cenderamata terkurasi untuk alumni, tamu kehormatan, dan keluarga santri.', 'sort_order' => 6],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $imgPath = HeritageAssetGenerator::generateCategoryImage($cat['slug'], $cat['name']);
            $categories[$cat['slug']] = Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'image' => $imgPath,
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $productsData = [
            [
                'category' => 'busana-peci',
                'name' => 'Koko Heritage Milad 2 Abad',
                'slug' => 'koko-heritage-milad-2-abad',
                'sku' => 'PNY-BSN-001',
                'description' => 'Baju koko katun toyobo premium dengan bordir emblem resmi Milad 2 Abad PP. Panyeppen di dada dan kerah. Nyaman dipakai untuk pengajian akbar, haul, dan acara silaturahmi alumni.',
                'price' => 225000,
                'discount_price' => 185000,
                'stock' => 120,
                'weight' => 350,
                'sold_count' => 84,
                'is_featured' => true,
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Deep Green', 'sku' => 'PNY-BSN-001-M-GRN', 'price_adjustment' => 0, 'stock' => 40],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Deep Green', 'sku' => 'PNY-BSN-001-L-GRN', 'price_adjustment' => 0, 'stock' => 45],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Ivory', 'sku' => 'PNY-BSN-001-XL-IVR', 'price_adjustment' => 10000, 'stock' => 35],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Peci Songkok Beludru Emblem 2 Abad',
                'slug' => 'peci-songkok-beludru-emblem-2-abad',
                'sku' => 'PNY-BSN-002',
                'description' => 'Songkok nasional berbahan beludru halus anti-air dengan pin logam kuningan logo Milad 2 Abad Panyeppen. Dilengkapi kotak kemasan eksklusif bertinta emas.',
                'price' => 135000,
                'discount_price' => 115000,
                'stock' => 95,
                'weight' => 250,
                'sold_count' => 112,
                'is_featured' => true,
                'variants' => [
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 6', 'sku' => 'PNY-BSN-002-06', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 7', 'sku' => 'PNY-BSN-002-07', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 8', 'sku' => 'PNY-BSN-002-08', 'price_adjustment' => 0, 'stock' => 35],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Sarung Tenun Songket Panyeppen Edition',
                'slug' => 'sarung-tenun-songket-panyeppen-edition',
                'sku' => 'PNY-BSN-003',
                'description' => 'Sarung tenun motif klasik Madura berpadu warna Deep Green & Antique Gold. Diproduksi terbatas khusus peringatan dua abad berdirinya Pondok Pesantren Panyeppen.',
                'price' => 295000,
                'discount_price' => null,
                'stock' => 60,
                'weight' => 550,
                'sold_count' => 63,
                'is_featured' => true,
                'variants' => [
                    ['variant_name' => 'Warna', 'variant_value' => 'Deep Green Gold', 'sku' => 'PNY-BSN-003-DGG', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Warna', 'variant_value' => 'Charcoal Gold', 'sku' => 'PNY-BSN-003-CHG', 'price_adjustment' => 0, 'stock' => 25],
                ],
            ],
            [
                'category' => 'kitab-karya',
                'name' => 'Buku Sejarah 2 Abad Pondok Pesantren Panyeppen',
                'slug' => 'buku-sejarah-2-abad-panyeppen',
                'sku' => 'PNY-KTB-001',
                'description' => 'Edisi Hardcover 420 halaman yang mendokumentasikan jejak perjuangan para Masyayikh dari tahun 1826 hingga 2026, lengkap dengan arsip foto langka dan manuskrip bersejarah.',
                'price' => 175000,
                'discount_price' => 150000,
                'stock' => 150,
                'weight' => 850,
                'sold_count' => 145,
                'is_featured' => true,
                'variants' => [],
            ],
            [
                'category' => 'kitab-karya',
                'name' => 'Mushaf Al-Quran & Terjemah Edisi Milad',
                'slug' => 'mushaf-alquran-edisi-milad',
                'sku' => 'PNY-KTB-002',
                'description' => 'Mushaf Al-Quran Rasm Utsmani ukuran A5 dengan sampul kulit sintetis emboss emas logo Milad 2 Abad, pita pembatas satin, dan kertas QPP ramah mata.',
                'price' => 145000,
                'discount_price' => null,
                'stock' => 80,
                'weight' => 620,
                'sold_count' => 58,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'aksesori-pin',
                'name' => 'Pin Lencana Kuningan Emas 2 Abad',
                'slug' => 'pin-lencana-kuningan-emas-2-abad',
                'sku' => 'PNY-AKS-001',
                'description' => 'Lencana resmi berbahan kuningan solid berlapis emas antik dengan pengait magnetik aman untuk jas, peci, dan pakaian resmi alumni.',
                'price' => 55000,
                'discount_price' => 45000,
                'stock' => 240,
                'weight' => 60,
                'sold_count' => 210,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'aksesori-pin',
                'name' => 'Tumbler Stainless Thermos Heritage 500ml',
                'slug' => 'tumbler-stainless-heritage-500ml',
                'sku' => 'PNY-AKS-002',
                'description' => 'Tumbler double-wall vacuum insulated tahan panas & dingin hingga 12 jam, finishing matte Deep Green dengan laser engraving kaligrafi Milad 2 Abad.',
                'price' => 125000,
                'discount_price' => 99000,
                'stock' => 75,
                'weight' => 380,
                'sold_count' => 79,
                'is_featured' => true,
                'variants' => [
                    ['variant_name' => 'Warna', 'variant_value' => 'Deep Green', 'sku' => 'PNY-AKS-002-GRN', 'price_adjustment' => 0, 'stock' => 45],
                    ['variant_name' => 'Warna', 'variant_value' => 'Matte Black Gold', 'sku' => 'PNY-AKS-002-BLK', 'price_adjustment' => 0, 'stock' => 30],
                ],
            ],
            [
                'category' => 'kaligrafi-dekorasi',
                'name' => 'Plakat Kayu Jati Ukir Monumen 2 Abad',
                'slug' => 'plakat-kayu-jati-ukir-monumen-2-abad',
                'sku' => 'PNY-KLG-001',
                'description' => 'Cenderamata kayu jati Perhutani pilihan dengan ukiran presisi siluet gerbang utama PP. Panyeppen dan pelat kuningan bertuliskan "1826 - 2026".',
                'price' => 275000,
                'discount_price' => 245000,
                'stock' => 30,
                'weight' => 950,
                'sold_count' => 34,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'perlengkapan-ibadah',
                'name' => 'Sajadah Tenun Turki Motif Mihrab Panyeppen',
                'slug' => 'sajadah-tenun-turki-motif-mihrab',
                'sku' => 'PNY-IBD-001',
                'description' => 'Sajadah tenun lembut tebal 7mm dengan motif mihrab klasik dan benang emas elegan, hadir dalam tas serut kanvas bertanda resmi panitia.',
                'price' => 165000,
                'discount_price' => null,
                'stock' => 85,
                'weight' => 520,
                'sold_count' => 67,
                'is_featured' => true,
                'variants' => [],
            ],
            [
                'category' => 'paket-bundling',
                'name' => 'Hampers Eksklusif Alumni Milad 2 Abad',
                'slug' => 'hampers-eksklusif-alumni-milad-2-abad',
                'sku' => 'PNY-BND-001',
                'description' => 'Paket hadiah prestisius berisi Buku Sejarah 2 Abad, Sarung Tenun Songket, Pin Lencana Emas, dan Kartu Ucapan Resmi Pengasuh dalam hardbox premium.',
                'price' => 525000,
                'discount_price' => 450000,
                'stock' => 40,
                'weight' => 1650,
                'sold_count' => 48,
                'is_featured' => true,
                'variants' => [
                    ['variant_name' => 'Tipe Paket', 'variant_value' => 'Standard Hardbox', 'sku' => 'PNY-BND-001-STD', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Tipe Paket', 'variant_value' => 'VIP + Plakat Jati', 'sku' => 'PNY-BND-001-VIP', 'price_adjustment' => 175000, 'stock' => 15],
                ],
            ],
        ];

        $seededProducts = [];
        foreach ($productsData as $item) {
            $category = $categories[$item['category']];
            $product = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'discount_price' => $item['discount_price'],
                    'stock' => $item['stock'],
                    'reserved_stock' => 0,
                    'min_stock_threshold' => 10,
                    'weight' => $item['weight'],
                    'sold_count' => $item['sold_count'],
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                ]
            );

            if ($product->images()->count() === 0) {
                for ($v = 1; $v <= 3; $v++) {
                    $imgPath = HeritageAssetGenerator::generateProductImage(
                        $product->slug,
                        $product->name,
                        $category->name,
                        $v
                    );
                    ProductImage::query()->create([
                        'product_id' => $product->id,
                        'image_path' => $imgPath,
                        'is_primary' => $v === 1,
                        'sort_order' => $v,
                    ]);
                }
            }

            foreach ($item['variants'] as $variantData) {
                ProductVariant::query()->updateOrCreate(
                    ['sku' => $variantData['sku']],
                    [
                        'product_id' => $product->id,
                        'variant_name' => $variantData['variant_name'],
                        'variant_value' => $variantData['variant_value'],
                        'price_adjustment' => $variantData['price_adjustment'],
                        'stock' => $variantData['stock'],
                        'reserved_stock' => 0,
                        'is_active' => true,
                    ]
                );
            }

            if ($product->inventoryTransactions()->count() === 0) {
                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'note' => 'Stok awal persiapan Milad 2 Abad PP. Panyeppen',
                    'created_by' => $superAdmin->id,
                ]);
            }

            $seededProducts[$product->slug] = $product;
        }

        Coupon::query()->updateOrCreate(
            ['code' => 'MILAD2ABAD'],
            [
                'description' => 'Diskon 10% menyambut dua abad Pondok Pesantren Panyeppen (maks. Rp 50.000)',
                'discount_type' => DiscountType::PERCENTAGE,
                'discount_value' => 10,
                'minimum_purchase' => 150000,
                'maximum_discount' => 50000,
                'usage_limit' => 500,
                'used_count' => 12,
                'starts_at' => now()->subDays(10),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'ALUMNI20'],
            [
                'description' => 'Potongan langsung Rp 20.000 khusus alumni & keluarga santri',
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 20000,
                'minimum_purchase' => 100000,
                'maximum_discount' => null,
                'usage_limit' => 300,
                'used_count' => 8,
                'starts_at' => now()->subDays(5),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        if (Order::query()->count() === 0) {
            $sampleOrder1 = Order::query()->create([
                'order_number' => 'PNY-261229-A8F31',
                'customer_name' => 'Ustadz Ahmad Fauzi',
                'customer_phone' => '081234567890',
                'customer_email' => 'ahmad.fauzi@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'subtotal' => 335000,
                'discount_total' => 0,
                'shipping_cost' => 0,
                'grand_total' => 335000,
                'order_status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Diambil saat acara pembukaan Milad.',
                'stock_deducted' => true,
                'stock_released' => false,
                'expires_at' => now()->addHours(24),
                'created_at' => now()->subDays(2),
            ]);

            $p1 = $seededProducts['koko-heritage-milad-2-abad'];
            $p2 = $seededProducts['buku-sejarah-2-abad-panyeppen'];

            OrderItem::query()->create([
                'order_id' => $sampleOrder1->id,
                'product_id' => $p1->id,
                'product_name' => $p1->name,
                'sku' => $p1->sku,
                'variant_snapshot' => ['Ukuran' => 'L - Deep Green'],
                'price' => 185000,
                'quantity' => 1,
                'subtotal' => 185000,
            ]);

            OrderItem::query()->create([
                'order_id' => $sampleOrder1->id,
                'product_id' => $p2->id,
                'product_name' => $p2->name,
                'sku' => $p2->sku,
                'variant_snapshot' => null,
                'price' => 150000,
                'quantity' => 1,
                'subtotal' => 150000,
            ]);

            $payment1 = Payment::query()->create([
                'order_id' => $sampleOrder1->id,
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'amount' => 335000,
                'status' => PaymentStatus::PAID,
                'verified_by' => $superAdmin->id,
                'verified_at' => now()->subDays(2)->addHours(2),
            ]);

            PaymentLog::query()->create([
                'payment_id' => $payment1->id,
                'action' => 'VERIFIED',
                'status' => PaymentStatus::PAID->value,
                'note' => 'Mutasi rekening BSI terverifikasi.',
                'acted_by' => $superAdmin->id,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $sampleOrder1->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'description' => 'Pesanan dibuat oleh pembeli.',
                'created_at' => now()->subDays(2),
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $sampleOrder1->id,
                'status' => OrderStatus::PROCESSING,
                'description' => 'Pembayaran diverifikasi oleh panitia.',
                'changed_by' => $superAdmin->id,
                'created_at' => now()->subDays(2)->addHours(2),
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $sampleOrder1->id,
                'status' => OrderStatus::COMPLETED,
                'description' => 'Pesanan telah diambil di stand resmi PP. Panyeppen.',
                'changed_by' => $superAdmin->id,
                'created_at' => now()->subDays(1),
            ]);
        }

        $supplierKonveksi = Supplier::query()->updateOrCreate(
            ['code' => 'SUP-001'],
            [
                'name' => 'Konveksi Al-Barokah Pamekasan',
                'contact_person' => 'H. Abdul Karim',
                'phone' => '081230001122',
                'email' => 'order@albarokah-konveksi.example.com',
                'address' => 'Jl. Raya Palengaan KM 5, Pamekasan, Madura',
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'bank_account_number' => '7112233445',
                'bank_account_holder' => 'CV Al-Barokah Konveksi',
                'is_active' => true,
            ]
        );

        Supplier::query()->updateOrCreate(
            ['code' => 'SUP-002'],
            [
                'name' => 'Percetakan Turats Madura',
                'contact_person' => 'Ust. Fathurrahman',
                'phone' => '081350004455',
                'email' => 'percetakan@turats.example.com',
                'address' => 'Jl. Trunojoyo No. 88, Pamekasan, Madura',
                'bank_name' => 'Bank Mandiri',
                'bank_account_number' => '1400088990011',
                'bank_account_holder' => 'Percetakan Turats Madura',
                'is_active' => true,
            ]
        );

        Supplier::query()->updateOrCreate(
            ['code' => 'SUP-003'],
            [
                'name' => 'Pengrajin Jati Sumenep',
                'contact_person' => 'Bapak Syafiudin',
                'phone' => '081770006677',
                'address' => 'Sentra Ukir Karduluk, Sumenep, Madura',
                'bank_name' => 'BRI',
                'bank_account_number' => '009501002233501',
                'bank_account_holder' => 'Syafiudin',
                'is_active' => true,
            ]
        );

        if (PurchaseOrder::query()->count() === 0) {
            $koko = $seededProducts['koko-heritage-milad-2-abad'];
            $peci = $seededProducts['peci-songkok-beludru-emblem-2-abad'];

            $samplePo = PurchaseOrder::query()->create([
                'po_number' => 'PO-261229-KVN01',
                'supplier_id' => $supplierKonveksi->id,
                'created_by' => $superAdmin->id,
                'approved_by' => $superAdmin->id,
                'approved_at' => now()->subDays(3),
                'order_date' => now()->subDays(3)->toDateString(),
                'expected_date' => now()->addDays(4)->toDateString(),
                'status' => PurchaseOrderStatus::ORDERED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'dp_amount' => 4500000,
                'paid_amount' => 4500000,
                'payment_status' => PurchaseOrderPaymentStatus::DP_PAID,
                'subtotal' => 9000000,
                'discount_total' => 0,
                'tax_total' => 0,
                'shipping_cost' => 0,
                'grand_total' => 9000000,
                'notes' => 'Restock gelombang 2 Koko & Peci Milad Dua Abad (DP 50%, pelunasan saat barang tiba).',
            ]);

            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $samplePo->id,
                'product_id' => $koko->id,
                'product_name' => $koko->name,
                'sku' => $koko->sku,
                'quantity_ordered' => 50,
                'quantity_received' => 0,
                'unit_cost' => 120000,
                'subtotal' => 6000000,
            ]);

            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $samplePo->id,
                'product_id' => $peci->id,
                'product_name' => $peci->name,
                'sku' => $peci->sku,
                'quantity_ordered' => 50,
                'quantity_received' => 0,
                'unit_cost' => 60000,
                'subtotal' => 3000000,
            ]);

            PurchaseOrderPayment::query()->create([
                'purchase_order_id' => $samplePo->id,
                'payment_type' => PurchaseOrderPaymentType::DP,
                'payment_method' => 'bank_transfer',
                'amount' => 4500000,
                'paid_at' => now()->subDays(3),
                'reference_number' => 'TRF-BSI-261226-001',
                'notes' => 'Pembayaran DP 50% ke Konveksi Al-Barokah',
                'recorded_by' => $superAdmin->id,
            ]);
        }
    }
}
