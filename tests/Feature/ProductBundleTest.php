<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductBundleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_bundle_package_and_public_can_view_and_checkout(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN_PRODUK,
            'is_active' => true,
        ]);

        $category = Category::query()->create([
            'name' => 'Paket & Bundling',
            'slug' => 'paket-bundling',
            'is_active' => true,
        ]);

        $sarung = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Sarung Tenun Songket',
            'slug' => 'sarung-tenun-songket',
            'sku' => 'PNY-SRG-01',
            'description' => 'Sarung tenun edisi khusus',
            'price' => 295000,
            'stock' => 20,
            'is_active' => true,
        ]);

        // Create bundle via Admin API
        $createResp = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'Paket Lengkap Milad',
                'sku' => 'PNY-PKT-001',
                'description' => 'Paket lengkap semua item masuk',
                'price' => 600000,
                'discount_price' => 495000,
                'stock' => 15,
                'min_stock_threshold' => 3,
                'is_featured' => true,
                'is_bundle' => true,
                'bundle_label' => 'Paket Lengkap',
                'is_active' => true,
                'bundle_items' => [
                    [
                        'item_product_id' => $sarung->id,
                        'item_name' => $sarung->name,
                        'item_price' => 295000,
                        'quantity' => 1,
                        'notes' => 'Motif resmi',
                    ],
                    [
                        'item_product_id' => null,
                        'item_name' => 'Peci Songkok & Buku Sejarah',
                        'item_price' => 275000,
                        'quantity' => 1,
                    ],
                ],
            ]);

        $createResp->assertCreated()
            ->assertJsonPath('data.is_bundle', true)
            ->assertJsonPath('data.bundle_label', 'Paket Lengkap')
            ->assertJsonCount(2, 'data.bundle_items')
            ->assertJsonPath('data.bundle_items_total_value', 570000);

        $bundleId = $createResp->json('data.id');
        $bundleSlug = $createResp->json('data.slug');

        // Edit bundle & add another item
        $updateResp = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$bundleId}", [
                'name' => 'Paket Lengkap Milad (Revisi)',
                'bundle_label' => 'Paket Lengkap',
                'is_bundle' => true,
                'bundle_items' => [
                    [
                        'item_product_id' => $sarung->id,
                        'item_name' => $sarung->name,
                        'item_price' => 295000,
                        'quantity' => 1,
                    ],
                    [
                        'item_product_id' => null,
                        'item_name' => 'Baju Koko Heritage',
                        'item_price' => 185000,
                        'quantity' => 1,
                    ],
                    [
                        'item_product_id' => null,
                        'item_name' => 'Pin Kuningan & Tasbih',
                        'item_price' => 95000,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $updateResp->assertOk()
            ->assertJsonPath('data.name', 'Paket Lengkap Milad (Revisi)')
            ->assertJsonCount(3, 'data.bundle_items')
            ->assertJsonPath('data.bundle_items_total_value', 670000);

        // Public catalog filter ?bundle=1 returns the bundle and excludes single product
        $this->getJson('/api/v1/products?bundle=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $bundleSlug)
            ->assertJsonPath('data.0.bundle_items_count', 3);

        // Public detail returns bundle items
        $this->getJson("/api/v1/products/{$bundleSlug}")
            ->assertOk()
            ->assertJsonPath('data.is_bundle', true)
            ->assertJsonPath('data.bundle_items.0.item_product_slug', 'sarung-tenun-songket')
            ->assertJsonCount(3, 'data.bundle_items');

        // Guest checkout on bundle reserves bundle stock cleanly
        $this->postJson('/api/v1/checkout', [
            'customer' => [
                'name' => 'Ahmad Alumni',
                'phone' => '081234567890',
            ],
            'fulfillment_method' => 'pickup',
            'payment_method' => 'bank_transfer',
            'items' => [
                ['product_id' => $bundleId, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.grand_total', 990000);

        $this->assertDatabaseHas('products', [
            'id' => $bundleId,
            'reserved_stock' => 2,
        ]);
    }
}
