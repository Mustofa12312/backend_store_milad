<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreOrderTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Busana Heritage',
            'slug' => 'busana-'.uniqid(),
            'is_active' => true,
        ]);
    }

    private function createPreorderProduct(int $stock = 0, ?int $quota = 5): Product
    {
        $category = $this->createCategory();

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Heritage Batch 2',
            'slug' => 'kaos-batch-2-'.uniqid(),
            'sku' => 'PNY-PO-'.uniqid(),
            'description' => 'Produk edisi pre-order batch 2',
            'price' => 150000,
            'stock' => $stock,
            'reserved_stock' => 0,
            'is_preorder' => true,
            'preorder_estimate' => 'Estimasi siap 14 hari kerja',
            'preorder_quota' => $quota,
            'preorder_count' => 0,
            'is_active' => true,
        ]);
    }

    public function test_preorder_catalog_and_guest_checkout_tracks_quota_without_negative_stock(): void
    {
        $poProduct = $this->createPreorderProduct(stock: 0, quota: 5);
        $readyProduct = Product::query()->create([
            'category_id' => $poProduct->category_id,
            'name' => 'Pin Ready Stock',
            'slug' => 'pin-ready-'.uniqid(),
            'sku' => 'PNY-RDY-'.uniqid(),
            'description' => 'Ready stock item',
            'price' => 50000,
            'stock' => 10,
            'reserved_stock' => 0,
            'is_preorder' => false,
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/products?preorder=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $poProduct->id)
            ->assertJsonPath('data.0.can_preorder', true)
            ->assertJsonPath('data.0.preorder_remaining', 5);

        $this->getJson("/api/v1/products/{$poProduct->slug}")
            ->assertOk()
            ->assertJsonPath('data.can_preorder', true)
            ->assertJsonPath('data.preorder_estimate', 'Estimasi siap 14 hari kerja');

        // Checkout mixed cart: 2 pre-order + 1 ready-stock
        $res = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Zaid', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'payment_method' => 'bank_transfer',
            'items' => [
                ['product_id' => $poProduct->id, 'quantity' => 2],
                ['product_id' => $readyProduct->id, 'quantity' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.is_preorder', true)
            ->assertJsonPath('data.preorder_estimate', 'Estimasi siap 14 hari kerja')
            ->assertJsonPath('data.order.is_preorder', true)
            ->assertJsonPath('data.order.preorder_estimate', 'Estimasi siap 14 hari kerja')
            ->assertJsonPath('data.grand_total', 350000);

        $poProduct->refresh();
        $readyProduct->refresh();

        $this->assertSame(0, $poProduct->stock);
        $this->assertSame(0, $poProduct->reserved_stock);
        $this->assertSame(2, $poProduct->preorder_count);
        $this->assertSame(3, $poProduct->preorder_remaining);
        $this->assertSame(1, $readyProduct->reserved_stock);

        // Exceeding remaining pre-order quota must be rejected
        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Umar', 'phone' => '081234567891'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $poProduct->id, 'quantity' => 4]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        // Verify payment: sold_count updates cleanly without negative physical stock
        $admin = User::factory()->create(['role' => UserRole::ADMIN_KEUANGAN, 'is_active' => true]);
        $order = Order::query()->where('order_number', $res->json('data.order_number'))->firstOrFail();

        app(PaymentService::class)->verify($order->payment, $admin);

        $poProduct->refresh();
        $readyProduct->refresh();
        $this->assertSame(0, $poProduct->stock);
        $this->assertSame(2, $poProduct->sold_count);
        $this->assertSame(9, $readyProduct->stock);
        $this->assertSame(0, $readyProduct->reserved_stock);
        $this->assertSame(1, $readyProduct->sold_count);
    }

    public function test_expired_and_cancelled_preorders_release_quota_cleanly(): void
    {
        $poProduct = $this->createPreorderProduct(stock: 0, quota: 4);

        $res1 = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Ali', 'phone' => '081200001111'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $poProduct->id, 'quantity' => 3]],
        ])->assertCreated();

        $this->assertSame(3, $poProduct->fresh()->preorder_count);

        $order1 = Order::query()->where('order_number', $res1->json('data.order_number'))->firstOrFail();
        $order1->update(['expires_at' => now()->subMinute()]);

        app(OrderService::class)->expireOverdueOrders();

        $this->assertSame(OrderStatus::EXPIRED, $order1->fresh()->order_status);
        $this->assertSame(0, $poProduct->fresh()->preorder_count);
        $this->assertSame(4, $poProduct->fresh()->preorder_remaining);

        // Paid pre-order then cancelled
        $res2 = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Hasan', 'phone' => '081200002222'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $poProduct->id, 'quantity' => 2]],
        ])->assertCreated();

        $admin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);
        $order2 = Order::query()->where('order_number', $res2->json('data.order_number'))->firstOrFail();
        app(PaymentService::class)->verify($order2->payment, $admin);

        $this->assertSame(PaymentStatus::PAID, $order2->fresh()->payment_status);
        $this->assertSame(2, $poProduct->fresh()->sold_count);

        app(OrderService::class)->updateStatus($order2->fresh(), OrderStatus::CANCELLED, 'Dibatalkan pembeli', $admin);

        $poProduct->refresh();
        $this->assertSame(0, $poProduct->stock);
        $this->assertSame(0, $poProduct->preorder_count);
        $this->assertSame(0, $poProduct->sold_count);
    }

    public function test_admin_can_configure_preorder_on_product(): void
    {
        $category = $this->createCategory();
        $admin = User::factory()->create(['role' => UserRole::ADMIN_PRODUK, 'is_active' => true]);

        $res = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Jaket Alumni 2 Abad',
            'sku' => 'PNY-JKT-001',
            'description' => 'Jaket bordir eksklusif sistem PO',
            'price' => 320000,
            'stock' => 0,
            'is_preorder' => true,
            'preorder_estimate' => 'Estimasi kirim 21 hari',
            'preorder_quota' => 50,
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.is_preorder', true)
            ->assertJsonPath('data.preorder_estimate', 'Estimasi kirim 21 hari')
            ->assertJsonPath('data.preorder_quota', 50);

        $productId = $res->json('data.id');

        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/admin/products/{$productId}", [
            'preorder_quota' => 80,
        ])->assertOk()->assertJsonPath('data.preorder_quota', 80);

        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/admin/products/{$productId}", [
            'discount_price' => 350000,
        ])->assertStatus(422)->assertJsonValidationErrors(['discount_price']);
    }

    public function test_multivariant_preorder_enforces_shared_quota_and_status_guards(): void
    {
        $poProduct = $this->createPreorderProduct(stock: 0, quota: 5);
        $varL = ProductVariant::query()->create([
            'product_id' => $poProduct->id,
            'variant_name' => 'Ukuran',
            'variant_value' => 'L',
            'sku' => 'PNY-PO-L-'.uniqid(),
            'price_adjustment' => 0,
            'stock' => 0,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);
        $varXL = ProductVariant::query()->create([
            'product_id' => $poProduct->id,
            'variant_name' => 'Ukuran',
            'variant_value' => 'XL',
            'sku' => 'PNY-PO-XL-'.uniqid(),
            'price_adjustment' => 5000,
            'stock' => 0,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        // Two variants of same product exceeding shared quota (3 + 3 > 5) must fail
        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Ahmad', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'items' => [
                ['product_id' => $poProduct->id, 'variant_id' => $varL->id, 'quantity' => 3],
                ['product_id' => $poProduct->id, 'variant_id' => $varXL->id, 'quantity' => 3],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        $this->assertSame(0, $poProduct->fresh()->preorder_count);

        // Within shared quota (2 + 3 == 5) succeeds
        $ok = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Ahmad', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'items' => [
                ['product_id' => $poProduct->id, 'variant_id' => $varL->id, 'quantity' => 2],
                ['product_id' => $poProduct->id, 'variant_id' => $varXL->id, 'quantity' => 3],
            ],
        ])->assertCreated();

        $this->assertSame(5, $poProduct->fresh()->preorder_count);
        $this->assertSame(0, $poProduct->fresh()->preorder_remaining);

        // Admin cannot move unpaid order directly to PROCESSING or reactivate cancelled order
        $admin = User::factory()->create(['role' => UserRole::ADMIN_PESANAN, 'is_active' => true]);
        $order = Order::query()->where('order_number', $ok->json('data.order_number'))->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => OrderStatus::PROCESSING->value])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => OrderStatus::CANCELLED->value])
            ->assertOk();

        $this->assertSame(0, $poProduct->fresh()->preorder_count);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => OrderStatus::PROCESSING->value])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_always_preorder_mode_and_availability_filters(): void
    {
        $category = $this->createCategory();

        // Product explicitly set to Pre-Order ("always") even if physical stock column > 0
        $alwaysPo = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Plakat Khusus Pre-Order',
            'slug' => 'plakat-khusus-po-'.uniqid(),
            'sku' => 'PNY-ALS-'.uniqid(),
            'description' => 'Hanya bisa dipesan melalui Pre-Order',
            'price' => 250000,
            'stock' => 10,
            'reserved_stock' => 0,
            'is_preorder' => true,
            'preorder_mode' => 'always',
            'preorder_estimate' => 'Estimasi 10 hari',
            'preorder_quota' => 20,
            'is_active' => true,
        ]);

        // Product with ready stock and auto-PO fallback when out of stock
        $readyFirst = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Ready Dulu',
            'slug' => 'kaos-ready-dulu-'.uniqid(),
            'sku' => 'PNY-RDY2-'.uniqid(),
            'description' => 'Beli langsung selama stok tersedia',
            'price' => 150000,
            'stock' => 5,
            'reserved_stock' => 0,
            'is_preorder' => true,
            'preorder_mode' => 'when_out_of_stock',
            'preorder_estimate' => 'Estimasi 7 hari',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/products?availability=preorder')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alwaysPo->id)
            ->assertJsonPath('data.0.can_preorder', true);

        $this->getJson('/api/v1/products?availability=ready')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $readyFirst->id)
            ->assertJsonPath('data.0.can_preorder', false);

        // Checkout on "always" PO product treats it as Pre-Order and leaves physical stock untouched
        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Fatimah', 'phone' => '081277778888'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $alwaysPo->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('data.is_preorder', true);

        $alwaysPo->refresh();
        $this->assertSame(10, $alwaysPo->stock);
        $this->assertSame(0, $alwaysPo->reserved_stock);
        $this->assertSame(2, $alwaysPo->preorder_count);
    }
}
