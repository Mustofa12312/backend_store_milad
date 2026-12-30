<?php

namespace Database\Seeders;

use App\Enums\InventoryTransactionType;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductBundleItem;
use App\Models\ProductImage;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;

class BundlePackageSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();

        $category = Category::query()->updateOrCreate(
            ['slug' => 'paket-bundling'],
            [
                'name' => 'Paket & Bundling',
                'description' => 'Koleksi Paket Lengkap dan Paket Hemat edisi Milad 2 Abad PP. Panyeppen.',
                'image' => HeritageAssetGenerator::generateCategoryImage('paket-bundling', 'Paket & Bundling'),
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $packages = [
            [
                'slug' => 'paket-lengkap-milad-2-abad',
                'sku' => 'PNY-PKT-LENGKAP',
                'name' => 'Paket Lengkap Milad 2 Abad',
                'bundle_label' => 'Paket Lengkap',
                'description' => 'Paket komplit berisi seluruh koleksi utama Milad 2 Abad PP. Panyeppen mulai dari sarung tenun, baju koko, peci songkok, kaos heritage, sajadah, buku sejarah, hingga pin & tasbih dalam kemasan eksklusif.',
                'price' => 1180000,
                'discount_price' => 950000,
                'stock' => 25,
                'min_stock_threshold' => 5,
                'weight' => 2600,
                'is_featured' => true,
                'items' => [
                    ['item_name' => 'Sarung Tenun Songket Panyeppen', 'item_price' => 295000, 'quantity' => 1, 'notes' => 'Motif resmi Milad 2 Abad'],
                    ['item_name' => 'Baju Koko Heritage Milad 2 Abad', 'item_price' => 185000, 'quantity' => 1, 'notes' => 'Tulis ukuran (M / L / XL) di catatan pesanan'],
                    ['item_name' => 'Peci Songkok Beludru 2 Abad', 'item_price' => 125000, 'quantity' => 1, 'notes' => 'Tulis nomor peci (6 / 7 / 8) di catatan pesanan'],
                    ['item_name' => 'Kaos Heritage Rawat Cipta', 'item_price' => 140000, 'quantity' => 1, 'notes' => 'Katun combed 24s'],
                    ['item_name' => 'Sajadah Tenun Motif Mihrab', 'item_price' => 165000, 'quantity' => 1, 'notes' => null],
                    ['item_name' => 'Buku Sejarah 2 Abad Panyeppen', 'item_price' => 150000, 'quantity' => 1, 'notes' => 'Edisi Hardcover'],
                    ['item_name' => 'Pin Lencana Kuningan Emas & Tasbih', 'item_price' => 120000, 'quantity' => 1, 'notes' => 'Sudah termasuk hardbox eksklusif'],
                ],
            ],
            [
                'slug' => 'paket-hemat-milad-2-abad',
                'sku' => 'PNY-PKT-HEMAT',
                'name' => 'Paket Hemat Milad 2 Abad',
                'bundle_label' => 'Paket Hemat',
                'description' => 'Paket ringkas harga lebih hemat berisi kaos heritage, peci songkok, dan pin lencana resmi Milad 2 Abad PP. Panyeppen.',
                'price' => 310000,
                'discount_price' => 265000,
                'stock' => 40,
                'min_stock_threshold' => 8,
                'weight' => 650,
                'is_featured' => true,
                'items' => [
                    ['item_name' => 'Kaos Heritage Rawat Cipta', 'item_price' => 140000, 'quantity' => 1, 'notes' => 'Tulis ukuran (M / L / XL) di catatan pesanan'],
                    ['item_name' => 'Peci Songkok Beludru 2 Abad', 'item_price' => 125000, 'quantity' => 1, 'notes' => 'Tulis nomor peci (6 / 7 / 8) di catatan pesanan'],
                    ['item_name' => 'Pin Lencana Kuningan Emas 2 Abad', 'item_price' => 45000, 'quantity' => 1, 'notes' => null],
                ],
            ],
        ];

        foreach ($packages as $pkg) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $pkg['slug']],
                [
                    'category_id' => $category->id,
                    'name' => $pkg['name'],
                    'sku' => $pkg['sku'],
                    'description' => $pkg['description'],
                    'price' => $pkg['price'],
                    'discount_price' => $pkg['discount_price'],
                    'stock' => $pkg['stock'],
                    'reserved_stock' => 0,
                    'min_stock_threshold' => $pkg['min_stock_threshold'],
                    'weight' => $pkg['weight'],
                    'sold_count' => 0,
                    'is_featured' => $pkg['is_featured'],
                    'is_bundle' => true,
                    'bundle_label' => $pkg['bundle_label'],
                    'is_preorder' => false,
                    'is_active' => true,
                ]
            );

            $product->bundleItems()->delete();
            foreach ($pkg['items'] as $idx => $item) {
                ProductBundleItem::query()->create([
                    'bundle_product_id' => $product->id,
                    'item_name' => $item['item_name'],
                    'item_price' => $item['item_price'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'],
                    'sort_order' => $idx + 1,
                ]);
            }

            if ($product->images()->count() === 0) {
                $imgPath = HeritageAssetGenerator::generateProductImage(
                    $product->slug,
                    $product->name,
                    $pkg['bundle_label'],
                    1
                );
                ProductImage::query()->create([
                    'product_id' => $product->id,
                    'image_path' => $imgPath,
                    'is_primary' => true,
                    'sort_order' => 1,
                ]);
            }

            if ($product->inventoryTransactions()->count() === 0) {
                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'note' => "Stok awal {$product->name}",
                    'created_by' => $admin?->id,
                ]);
            }
        }
    }
}
