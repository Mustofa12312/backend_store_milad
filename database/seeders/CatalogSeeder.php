<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\InventoryTransactionType;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $produkAdmin = User::query()->where('email', 'produk@panyeppen.com')->first()
            ?? User::query()->first();

        $categoriesData = [
            ['name' => 'Busana & Peci Heritage', 'slug' => 'busana-peci', 'description' => 'Koleksi busana santri, baju koko, sarung tenun, jaket alumni, dan peci eksklusif edisi Milad 2 Abad.', 'sort_order' => 1],
            ['name' => 'Kitab & Karya Tulis', 'slug' => 'kitab-karya', 'description' => 'Buku sejarah dua abad Panyeppen, biografi masayikh, dan cetakan kitab turats edisi khusus.', 'sort_order' => 2],
            ['name' => 'Aksesori & Pin Milad', 'slug' => 'aksesori-pin', 'description' => 'Pin kuningan berlapis emas, gantungan kunci, tasbih kayu cendana, dan tumbler edisi 2 Abad.', 'sort_order' => 3],
            ['name' => 'Kaligrafi & Dekorasi', 'slug' => 'kaligrafi-dekorasi', 'description' => 'Plakat kayu jati, bingkai kaligrafi ukir, dan hiasan dinding bertema warisan pesantren.', 'sort_order' => 4],
            ['name' => 'Perlengkapan Ibadah', 'slug' => 'perlengkapan-ibadah', 'description' => 'Sajadah tenun premium, mukena bordir Panyeppen, dan set hadiah ibadah.', 'sort_order' => 5],
            ['name' => 'Paket Bundling Eksklusif', 'slug' => 'paket-bundling', 'description' => 'Paket cenderamata terkurasi untuk alumni, tamu kehormatan, dan keluarga santri.', 'sort_order' => 6],
        ];

        $categories = [];
        $categoryImageOverrides = [
            'busana-peci' => 'produk/kaos-rawat-cipta-navy-detail.jpeg',
            'paket-bundling' => 'produk/peci-2-abad-rawat-cipta.jpeg',
        ];

        foreach ($categoriesData as $cat) {
            $imgPath = $categoryImageOverrides[$cat['slug']]
                ?? HeritageAssetGenerator::generateCategoryImage($cat['slug'], $cat['name']);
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
                'min_stock_threshold' => 15,
                'weight' => 350,
                'sold_count' => 84,
                'is_featured' => false,
                'images' => ['produk/kaos-rawat-cipta-putih.jpeg'],
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Deep Green', 'sku' => 'PNY-BSN-001-M-GRN', 'price_adjustment' => 0, 'stock' => 40],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Deep Green', 'sku' => 'PNY-BSN-001-L-GRN', 'price_adjustment' => 0, 'stock' => 45],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Ivory', 'sku' => 'PNY-BSN-001-XL-IVR', 'price_adjustment' => 10000, 'stock' => 35],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Peci Songkok Beludru 2 Abad Rawat Cipta',
                'slug' => 'peci-songkok-beludru-emblem-2-abad',
                'sku' => 'PNY-BSN-002',
                'description' => 'Songkok nasional berbahan beludru halus anti-air dengan bordir resmi "2 ABAD PPMU PANYEPPEN Rawat Cipta". Nyaman dipakai dan tampil berwibawa.',
                'price' => 150000,
                'discount_price' => 125000,
                'stock' => 95,
                'min_stock_threshold' => 15,
                'weight' => 250,
                'sold_count' => 185,
                'is_featured' => true,
                'images' => ['produk/peci-2-abad-rawat-cipta.jpeg'],
                'variants' => [
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 6', 'sku' => 'PNY-BSN-002-06', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 7', 'sku' => 'PNY-BSN-002-07', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Nomor', 'variant_value' => 'No. 8', 'sku' => 'PNY-BSN-002-08', 'price_adjustment' => 0, 'stock' => 35],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Kaos Heritage Rawat Cipta — Hitam',
                'slug' => 'kaos-heritage-rawat-cipta-hitam',
                'sku' => 'PNY-BSN-004',
                'description' => 'Kaos katun combed 24s premium warna hitam edisi resmi 2 Abad PPMU Panyeppen bertuliskan "RAWAT CIPTA — Berakar Pada Tradisi, Bertumbuh Dalam Inovasi".',
                'price' => 165000,
                'discount_price' => 140000,
                'stock' => 110,
                'min_stock_threshold' => 15,
                'weight' => 280,
                'sold_count' => 172,
                'is_featured' => true,
                'images' => ['produk/kaos-rawat-cipta-hitam-detail.jpeg', 'produk/kaos-rawat-cipta-hitam.jpeg'],
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Hitam', 'sku' => 'PNY-BSN-004-M', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Hitam', 'sku' => 'PNY-BSN-004-L', 'price_adjustment' => 0, 'stock' => 45],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Hitam', 'sku' => 'PNY-BSN-004-XL', 'price_adjustment' => 5000, 'stock' => 30],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Kaos Heritage Rawat Cipta — Navy',
                'slug' => 'kaos-heritage-rawat-cipta-navy',
                'sku' => 'PNY-BSN-005',
                'description' => 'Kaos oversized katun premium warna navy dengan ilustrasi arsitektur bersejarah PP. Panyeppen di bagian belakang dan emblem "RAWAT CIPTA" di dada.',
                'price' => 175000,
                'discount_price' => 149000,
                'stock' => 90,
                'min_stock_threshold' => 12,
                'weight' => 290,
                'sold_count' => 164,
                'is_featured' => true,
                'images' => ['produk/kaos-rawat-cipta-navy-detail.jpeg', 'produk/kaos-rawat-cipta-navy.jpeg'],
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Navy', 'sku' => 'PNY-BSN-005-M', 'price_adjustment' => 0, 'stock' => 30],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Navy', 'sku' => 'PNY-BSN-005-L', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Navy', 'sku' => 'PNY-BSN-005-XL', 'price_adjustment' => 5000, 'stock' => 25],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Kaos Heritage Rawat Cipta — Putih Masjid',
                'slug' => 'kaos-heritage-rawat-cipta-putih',
                'sku' => 'PNY-BSN-006',
                'description' => 'Kaos katun putih bersih dengan ilustrasi grafis Masjid & Komplek Pondok Pesantren Panyeppen bernuansa hijau heritage.',
                'price' => 155000,
                'discount_price' => 135000,
                'stock' => 85,
                'min_stock_threshold' => 12,
                'weight' => 260,
                'sold_count' => 158,
                'is_featured' => true,
                'images' => ['produk/kaos-rawat-cipta-putih.jpeg'],
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Putih', 'sku' => 'PNY-BSN-006-M', 'price_adjustment' => 0, 'stock' => 30],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Putih', 'sku' => 'PNY-BSN-006-L', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Putih', 'sku' => 'PNY-BSN-006-XL', 'price_adjustment' => 5000, 'stock' => 20],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Kaos Santri Walking Club — Slate Blue',
                'slug' => 'kaos-santri-walking-club-blue',
                'sku' => 'PNY-BSN-007',
                'description' => 'Kaos kasual edisi komunitas santri & alumni berwarna slate blue dengan sablon ilustrasi kegiatan kebersamaan di bagian belakang.',
                'price' => 145000,
                'discount_price' => null,
                'stock' => 70,
                'min_stock_threshold' => 10,
                'weight' => 260,
                'sold_count' => 68,
                'is_featured' => false,
                'images' => ['produk/kaos-walking-club-depan.jpeg', 'produk/kaos-walking-club-belakang.jpeg'],
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Blue', 'sku' => 'PNY-BSN-007-M', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Blue', 'sku' => 'PNY-BSN-007-L', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Blue', 'sku' => 'PNY-BSN-007-XL', 'price_adjustment' => 0, 'stock' => 20],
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
                'min_stock_threshold' => 10,
                'weight' => 550,
                'sold_count' => 63,
                'is_featured' => false,
                'variants' => [
                    ['variant_name' => 'Warna', 'variant_value' => 'Deep Green Gold', 'sku' => 'PNY-BSN-003-DGG', 'price_adjustment' => 0, 'stock' => 35],
                    ['variant_name' => 'Warna', 'variant_value' => 'Charcoal Gold', 'sku' => 'PNY-BSN-003-CHG', 'price_adjustment' => 0, 'stock' => 25],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Jaket Bomber Alumni 2 Abad Panyeppen',
                'slug' => 'jaket-alumni-2-abad',
                'sku' => 'PNY-BSN-008',
                'description' => 'Jaket bomber eksklusif bahan taslan waterproof lapis dakron halus dengan patch bordir timbul emblem Milad 2 Abad Panyeppen di dada dan punggung. Diproduksi eksklusif sistem Pre-Order.',
                'price' => 345000,
                'discount_price' => 299000,
                'stock' => 0,
                'min_stock_threshold' => 5,
                'weight' => 650,
                'sold_count' => 42,
                'is_featured' => true,
                'is_preorder' => true,
                'preorder_mode' => 'always',
                'preorder_estimate' => 'Estimasi produksi 14 hari kerja',
                'preorder_quota' => 100,
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Emerald', 'sku' => 'PNY-BSN-008-M', 'price_adjustment' => 0, 'stock' => 0],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Emerald', 'sku' => 'PNY-BSN-008-L', 'price_adjustment' => 0, 'stock' => 0],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Emerald', 'sku' => 'PNY-BSN-008-XL', 'price_adjustment' => 15000, 'stock' => 0],
                ],
            ],
            [
                'category' => 'busana-peci',
                'name' => 'Jas Almamater & Pin Kehormatan Milad 2 Abad',
                'slug' => 'jas-almamater-milad-2-abad',
                'sku' => 'PNY-BSN-009',
                'description' => 'Jas resmi alumni dan tokoh pesantren berbahan twist drill premium lengkap dengan pin kuningan 2 Abad. Dijahit sesuai pesanan (Pre-Order).',
                'price' => 485000,
                'discount_price' => null,
                'stock' => 0,
                'min_stock_threshold' => 5,
                'weight' => 780,
                'sold_count' => 19,
                'is_featured' => false,
                'is_preorder' => true,
                'preorder_mode' => 'always',
                'preorder_estimate' => 'Estimasi jahit 21 hari kerja',
                'preorder_quota' => 50,
                'variants' => [
                    ['variant_name' => 'Ukuran', 'variant_value' => 'M - Dark Moss', 'sku' => 'PNY-BSN-009-M', 'price_adjustment' => 0, 'stock' => 0],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'L - Dark Moss', 'sku' => 'PNY-BSN-009-L', 'price_adjustment' => 0, 'stock' => 0],
                    ['variant_name' => 'Ukuran', 'variant_value' => 'XL - Dark Moss', 'sku' => 'PNY-BSN-009-XL', 'price_adjustment' => 20000, 'stock' => 0],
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
                'min_stock_threshold' => 20,
                'weight' => 850,
                'sold_count' => 145,
                'is_featured' => false,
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
                'min_stock_threshold' => 15,
                'weight' => 620,
                'sold_count' => 58,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'kitab-karya',
                'name' => 'Biografi Masayikh & Sanad Keilmuan Panyeppen (Slipcase)',
                'slug' => 'biografi-masayikh-sanad-panyeppen',
                'sku' => 'PNY-KTB-003',
                'description' => 'Buku ensiklopedia sanad keilmuan dan manaqib para pengasuh PP. Miftahul Ulum Panyeppen dengan kotak slipcase eksklusif. Saat stok cetakan pertama habis otomatis masuk antrean cetak ulang (Pre-Order).',
                'price' => 235000,
                'discount_price' => 210000,
                'stock' => 0,
                'min_stock_threshold' => 10,
                'weight' => 1050,
                'sold_count' => 96,
                'is_featured' => true,
                'is_preorder' => true,
                'preorder_mode' => 'when_out_of_stock',
                'preorder_estimate' => 'Cetak ulang batch 2 (± 10 hari kerja)',
                'preorder_quota' => 80,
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
                'min_stock_threshold' => 25,
                'weight' => 60,
                'sold_count' => 130,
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
                'min_stock_threshold' => 12,
                'weight' => 380,
                'sold_count' => 79,
                'is_featured' => false,
                'variants' => [
                    ['variant_name' => 'Warna', 'variant_value' => 'Deep Green', 'sku' => 'PNY-AKS-002-GRN', 'price_adjustment' => 0, 'stock' => 45],
                    ['variant_name' => 'Warna', 'variant_value' => 'Matte Black Gold', 'sku' => 'PNY-AKS-002-BLK', 'price_adjustment' => 0, 'stock' => 30],
                ],
            ],
            [
                'category' => 'aksesori-pin',
                'name' => 'Tasbih Kayu Cendana 99 Butir Ukir Panyeppen',
                'slug' => 'tasbih-kayu-cendana-99-butir',
                'sku' => 'PNY-AKS-003',
                'description' => 'Tasbih 99 butir berbahan kayu cendana wangi alami dengan kepala tasbih ukiran kubah dan kotak beludru bertanda Milad 2 Abad.',
                'price' => 89000,
                'discount_price' => 75000,
                'stock' => 115,
                'min_stock_threshold' => 15,
                'weight' => 140,
                'sold_count' => 54,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'kaligrafi-dekorasi',
                'name' => 'Plakat Kayu Jati Ukir Monumen 2 Abad',
                'slug' => 'plakat-kayu-jati-ukir-monumen-2-abad',
                'sku' => 'PNY-KLG-001',
                'description' => 'Cenderamata kayu jati Perhutani pilihan dengan ukiran presisi siluet gerbang utama PP. Panyeppen dan pelat kuningan bertuliskan "1826 - 2026".',
                'price' => 275000,
                'discount_price' => 245000,
                'stock' => 8,
                'min_stock_threshold' => 10,
                'weight' => 950,
                'sold_count' => 34,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'kaligrafi-dekorasi',
                'name' => 'Kaligrafi Kufi Ayat Kursi Bingkai Jati 50x70',
                'slug' => 'kaligrafi-kufi-ayat-kursi-jati',
                'sku' => 'PNY-KLG-002',
                'description' => 'Hiasan dinding kaligrafi Kufi Murabba Ayat Kursi berlapis foil emas pada kanvas linen dengan bingkai kayu jati ukir khas Madura.',
                'price' => 420000,
                'discount_price' => 375000,
                'stock' => 5,
                'min_stock_threshold' => 8,
                'weight' => 2200,
                'sold_count' => 22,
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
                'min_stock_threshold' => 15,
                'weight' => 520,
                'sold_count' => 67,
                'is_featured' => false,
                'variants' => [],
            ],
            [
                'category' => 'perlengkapan-ibadah',
                'name' => 'Mukena Sutera Bordir Panyeppen Heritage',
                'slug' => 'mukena-sutera-bordir-panyeppen',
                'sku' => 'PNY-IBD-002',
                'description' => 'Mukena bahan armany silk sejuk dan jatuh dengan bordir bunga khas Madura dan tas travel serasi. Stok ready terbatas dan otomatis membuka Pre-Order saat habis.',
                'price' => 320000,
                'discount_price' => 285000,
                'stock' => 24,
                'min_stock_threshold' => 8,
                'weight' => 600,
                'sold_count' => 41,
                'is_featured' => false,
                'is_preorder' => true,
                'preorder_mode' => 'when_out_of_stock',
                'preorder_estimate' => 'Pre-order restock 12 hari kerja',
                'preorder_quota' => 60,
                'variants' => [],
            ],
            [
                'category' => 'paket-bundling',
                'name' => 'Hampers Eksklusif Alumni Milad 2 Abad',
                'slug' => 'hampers-eksklusif-alumni-milad-2-abad',
                'sku' => 'PNY-BND-001',
                'description' => 'Paket hadiah prestisius berisi Kaos Rawat Cipta, Peci Songkok 2 Abad, Buku Sejarah 2 Abad, dan Kartu Ucapan Resmi Pengasuh dalam hardbox premium.',
                'price' => 525000,
                'discount_price' => 450000,
                'stock' => 40,
                'min_stock_threshold' => 8,
                'weight' => 1650,
                'sold_count' => 92,
                'is_featured' => true,
                'images' => ['produk/peci-2-abad-rawat-cipta.jpeg', 'produk/kaos-rawat-cipta-putih.jpeg', 'produk/kaos-rawat-cipta-navy.jpeg'],
                'variants' => [
                    ['variant_name' => 'Tipe Paket', 'variant_value' => 'Standard Hardbox', 'sku' => 'PNY-BND-001-STD', 'price_adjustment' => 0, 'stock' => 25],
                    ['variant_name' => 'Tipe Paket', 'variant_value' => 'VIP + Plakat Jati', 'sku' => 'PNY-BND-001-VIP', 'price_adjustment' => 175000, 'stock' => 15],
                ],
            ],
            [
                'category' => 'paket-bundling',
                'name' => 'Paket Takrim Tamu Agung & Kitab Kenangan (Arsip)',
                'slug' => 'paket-takrim-tamu-agung-arsip',
                'sku' => 'PNY-BND-002',
                'description' => 'Paket cenderamata khusus tamu VVIP seremonial pembukaan (diarsipkan sementara).',
                'price' => 750000,
                'discount_price' => null,
                'stock' => 12,
                'min_stock_threshold' => 5,
                'weight' => 2100,
                'sold_count' => 15,
                'is_featured' => false,
                'is_active' => false,
                'variants' => [],
            ],
        ];

        $hasExistingOrders = \App\Models\Order::query()->exists();

        foreach ($productsData as $item) {
            $category = $categories[$item['category']];
            $existingProduct = Product::query()->where('slug', $item['slug'])->first();

            $productAttributes = [
                'category_id' => $category->id,
                'name' => $item['name'],
                'sku' => $item['sku'],
                'description' => $item['description'],
                'price' => $item['price'],
                'discount_price' => $item['discount_price'],
                'stock' => $existingProduct && $hasExistingOrders ? $existingProduct->stock : $item['stock'],
                'reserved_stock' => $existingProduct && $hasExistingOrders ? $existingProduct->reserved_stock : 0,
                'min_stock_threshold' => $item['min_stock_threshold'] ?? 10,
                'weight' => $item['weight'],
                'sold_count' => $existingProduct && $hasExistingOrders ? $existingProduct->sold_count : $item['sold_count'],
                'is_featured' => $item['is_featured'],
                'is_preorder' => $item['is_preorder'] ?? false,
                'preorder_mode' => $item['preorder_mode'] ?? 'always',
                'preorder_estimate' => $item['preorder_estimate'] ?? null,
                'preorder_quota' => $item['preorder_quota'] ?? null,
                'preorder_count' => $existingProduct && $hasExistingOrders ? $existingProduct->preorder_count : 0,
                'is_active' => $item['is_active'] ?? true,
            ];

            $product = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                $productAttributes
            );

            if (! empty($item['images'])) {
                $product->images()->delete();
                foreach ($item['images'] as $idx => $imgPath) {
                    ProductImage::query()->create([
                        'product_id' => $product->id,
                        'image_path' => $imgPath,
                        'is_primary' => $idx === 0,
                        'sort_order' => $idx + 1,
                    ]);
                }
            } elseif ($product->images()->count() === 0) {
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
                $existingVariant = ProductVariant::query()->where('sku', $variantData['sku'])->first();
                ProductVariant::query()->updateOrCreate(
                    ['sku' => $variantData['sku']],
                    [
                        'product_id' => $product->id,
                        'variant_name' => $variantData['variant_name'],
                        'variant_value' => $variantData['variant_value'],
                        'price_adjustment' => $variantData['price_adjustment'],
                        'stock' => $existingVariant && $hasExistingOrders ? $existingVariant->stock : $variantData['stock'],
                        'reserved_stock' => $existingVariant && $hasExistingOrders ? $existingVariant->reserved_stock : 0,
                        'is_active' => true,
                    ]
                );
            }

            if ($product->stock > 0 && $product->inventoryTransactions()->count() === 0) {
                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'note' => 'Stok awal persiapan Milad 2 Abad PP. Panyeppen',
                    'created_by' => $produkAdmin?->id,
                    'created_at' => now()->subDays(14),
                    'updated_at' => now()->subDays(14),
                ]);
            }
        }

        $coupons = [
            [
                'code' => 'MILAD2ABAD',
                'description' => 'Diskon 10% menyambut dua abad Pondok Pesantren Panyeppen (maks. Rp 50.000)',
                'discount_type' => DiscountType::PERCENTAGE,
                'discount_value' => 10,
                'minimum_purchase' => 150000,
                'maximum_discount' => 50000,
                'usage_limit' => 500,
                'used_count' => 0,
                'starts_at' => now()->subDays(15),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'ALUMNI20',
                'description' => 'Potongan langsung Rp 20.000 khusus alumni & keluarga santri',
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 20000,
                'minimum_purchase' => 100000,
                'maximum_discount' => null,
                'usage_limit' => 300,
                'used_count' => 0,
                'starts_at' => now()->subDays(12),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'SANTRIHEMAT',
                'description' => 'Potongan Rp 15.000 untuk pembelian perlengkapan santri & kitab',
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 15000,
                'minimum_purchase' => 80000,
                'maximum_discount' => null,
                'usage_limit' => 200,
                'used_count' => 0,
                'starts_at' => now()->subDays(10),
                'expires_at' => now()->addMonths(4),
                'is_active' => true,
            ],
            [
                'code' => 'HAULAKBAR25',
                'description' => 'Diskon spesial Haul Akbar 15% (maks. Rp 75.000) minimal belanja Rp 300.000',
                'discount_type' => DiscountType::PERCENTAGE,
                'discount_value' => 15,
                'minimum_purchase' => 300000,
                'maximum_discount' => 75000,
                'usage_limit' => 150,
                'used_count' => 0,
                'starts_at' => now()->subDays(7),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'EARLYBIRD1826',
                'description' => 'Promo Early Bird gelombang pertama (masa berlaku berakhir)',
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 25000,
                'minimum_purchase' => 150000,
                'maximum_discount' => null,
                'usage_limit' => 100,
                'used_count' => 42,
                'starts_at' => now()->subDays(30),
                'expires_at' => now()->subDays(3),
                'is_active' => true,
            ],
            [
                'code' => 'VIPTAMU50',
                'description' => 'Kupon khusus tamu kehormatan (nonaktif / draft panitia)',
                'discount_type' => DiscountType::FIXED,
                'discount_value' => 50000,
                'minimum_purchase' => 250000,
                'maximum_discount' => null,
                'usage_limit' => 50,
                'used_count' => 0,
                'starts_at' => now()->addDays(1),
                'expires_at' => now()->addMonths(2),
                'is_active' => false,
            ],
        ];

        foreach ($coupons as $couponData) {
            $existingCoupon = Coupon::query()->where('code', $couponData['code'])->first();
            if ($existingCoupon && $hasExistingOrders) {
                $couponData['used_count'] = $existingCoupon->used_count;
            }
            Coupon::query()->updateOrCreate(
                ['code' => $couponData['code']],
                $couponData
            );
        }
    }
}
