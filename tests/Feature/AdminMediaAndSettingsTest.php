<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_product_images_variants_and_delete_unused_product(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Aksesori',
            'slug' => 'aksesori',
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => UserRole::ADMIN_PRODUK, 'is_active' => true]);

        $createRes = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Tumbler Edisi 2 Abad',
            'sku' => 'PNY-TMB-99',
            'description' => 'Tumbler stainless',
            'price' => 120000,
            'stock' => 0,
            'is_active' => true,
        ])->assertCreated();

        $productId = $createRes->json('data.id');
        $initialImageId = $createRes->json('data.images.0.id');

        // Upload new product image
        $imgFile = UploadedFile::fake()->image('tumbler.jpg', 600, 600);
        $uploadRes = $this->actingAs($admin, 'sanctum')->postJson("/api/v1/admin/products/{$productId}/images", [
            'image' => $imgFile,
            'is_primary' => true,
        ])->assertCreated();

        $newImageId = collect($uploadRes->json('data.images'))->last()['id'];
        $this->assertNotEquals($initialImageId, $newImageId);

        // Switch primary back & delete second image
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$productId}/images/{$initialImageId}/primary")
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$productId}/images/{$newImageId}")
            ->assertOk();

        // Add variant and ensure parent stock syncs
        $varRes = $this->actingAs($admin, 'sanctum')->postJson("/api/v1/admin/products/{$productId}/variants", [
            'variant_name' => 'Warna',
            'variant_value' => 'Deep Green',
            'sku' => 'PNY-TMB-99-GRN',
            'price_adjustment' => 0,
            'stock' => 15,
        ])->assertCreated();

        $this->assertSame(15, Product::query()->findOrFail($productId)->stock);
        $variantId = $varRes->json('data.variants.0.id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$productId}/variants/{$variantId}", ['stock' => 25])
            ->assertOk();
        $this->assertSame(25, Product::query()->findOrFail($productId)->stock);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$productId}/variants/{$variantId}")
            ->assertOk();

        // Delete unused product
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$productId}")
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }

    public function test_admin_can_upload_category_image_and_qris_image_and_panel_path_is_separate(): void
    {
        Storage::fake('public');

        $adminProduk = User::factory()->create(['role' => UserRole::ADMIN_PRODUK, 'is_active' => true]);
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);

        $catRes = $this->actingAs($adminProduk, 'sanctum')->postJson('/api/v1/admin/categories', [
            'name' => 'Dekorasi',
            'sort_order' => 5,
            'is_active' => true,
        ])->assertCreated();

        $catId = $catRes->json('data.id');
        $this->assertNotEmpty($catRes->json('data.image'));

        $catImg = UploadedFile::fake()->image('dekorasi.png', 400, 400);
        $this->actingAs($adminProduk, 'sanctum')
            ->postJson("/api/v1/admin/categories/{$catId}/image", ['image' => $catImg])
            ->assertOk()
            ->assertJsonPath('success', true);

        $qrisImg = UploadedFile::fake()->image('qris-panitia.png', 500, 500);
        $qrisRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/v1/admin/settings/qris-image', ['qris_image' => $qrisImg])
            ->assertOk();

        $qrisUrl = $qrisRes->json('data.qris_image_url');
        $this->assertNotEmpty($qrisUrl);

        $this->getJson('/api/v1/store-config')
            ->assertOk()
            ->assertJsonPath('data.qris_image_url', $qrisUrl);
    }

    public function test_filament_panel_is_mounted_at_panel_and_not_admin(): void
    {
        $this->get('/panel/login')->assertOk();
        $this->get('/admin')->assertNotFound();
    }

    public function test_only_super_admin_can_toggle_order_tracking_and_it_blocks_public_tracking_when_off(): void
    {
        $category = Category::query()->create(['name' => 'Kitab', 'slug' => 'kitab-trk', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kitab Kuning',
            'slug' => 'kitab-kuning',
            'sku' => 'KTB-TRK-1',
            'description' => 'Kitab resmi',
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $checkout = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Ali', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $orderNumber = $checkout->json('data.order_number');

        $adminPesanan = User::factory()->create(['role' => UserRole::ADMIN_PESANAN, 'is_active' => true]);
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);

        // Non-super-admin cannot change settings
        $this->actingAs($adminPesanan, 'sanctum')
            ->patchJson('/api/v1/admin/settings', ['order_tracking_enabled' => false])
            ->assertForbidden();

        // Super admin disables order tracking
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson('/api/v1/admin/settings', ['order_tracking_enabled' => false])
            ->assertOk();

        $this->getJson('/api/v1/store-config')
            ->assertOk()
            ->assertJsonPath('data.order_tracking_enabled', false);

        $this->getJson("/api/v1/orders/{$orderNumber}?phone=081234567890")
            ->assertForbidden();

        // Super admin re-enables order tracking
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson('/api/v1/admin/settings', ['order_tracking_enabled' => true])
            ->assertOk();

        $this->getJson("/api/v1/orders/{$orderNumber}?phone=081234567890")
            ->assertOk()
            ->assertJsonPath('data.order_number', $orderNumber);
    }

    public function test_whatsapp_checkout_and_super_admin_toggle(): void
    {
        $category = Category::query()->create(['name' => 'Busana', 'slug' => 'busana-wa', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Peci WhatsApp',
            'slug' => 'peci-whatsapp',
            'sku' => 'PEC-WA-1',
            'description' => 'Peci resmi',
            'price' => 125000,
            'stock' => 10,
            'is_active' => true,
        ]);

        // Enabled by default
        $res = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Hasan', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'payment_method' => 'whatsapp',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('data.order.payment.payment_method', 'whatsapp');

        $this->assertSame(2, $product->fresh()->reserved_stock);
        $this->assertNotEmpty($res->json('data.order_number'));

        // Super admin disables whatsapp checkout
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson('/api/v1/admin/settings', ['whatsapp_checkout_enabled' => false])
            ->assertOk();

        $this->getJson('/api/v1/store-config')
            ->assertOk()
            ->assertJsonPath('data.whatsapp_checkout_enabled', false);

        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Umar', 'phone' => '081234567891'],
            'fulfillment_method' => 'pickup',
            'payment_method' => 'whatsapp',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
    }

    public function test_promo_banner_and_coupon_can_be_toggled_off_and_on(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);

        $coupon = Coupon::query()->create([
            'code' => 'MILAD2ABAD',
            'description' => 'Diskon 10%',
            'discount_type' => DiscountType::PERCENTAGE,
            'discount_value' => 10,
            'minimum_purchase' => 100000,
            'maximum_discount' => 50000,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // Coupon valid initially
        $this->postJson('/api/v1/coupons/validate', [
            'code' => 'MILAD2ABAD',
            'subtotal' => 200000,
        ])->assertOk();

        // Turn off coupon via admin API
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/v1/admin/coupons/{$coupon->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Disabled coupon is rejected at checkout validation
        $this->postJson('/api/v1/coupons/validate', [
            'code' => 'MILAD2ABAD',
            'subtotal' => 200000,
        ])->assertStatus(422);

        // Toggle promo banner off & customize text
        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson('/api/v1/admin/settings', [
                'promo_banner_enabled' => false,
                'promo_banner_label' => 'PROMO SPESIAL',
                'promo_banner_text' => 'Gratis ongkir alumni',
            ])->assertOk();

        $this->getJson('/api/v1/store-config')
            ->assertOk()
            ->assertJsonPath('data.promo_banner_enabled', false)
            ->assertJsonPath('data.promo_banner_label', 'PROMO SPESIAL')
            ->assertJsonPath('data.promo_banner_text', 'Gratis ongkir alumni');
    }
}
