<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCheckoutAndStockTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(int $stock = 10, float $price = 150000): Product
    {
        $category = Category::query()->create([
            'name' => 'Suvenir',
            'slug' => 'suvenir-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Buku Sejarah 2 Abad',
            'slug' => 'buku-sejarah-'.uniqid(),
            'sku' => 'PNY-'.uniqid(),
            'description' => 'Buku sejarah resmi',
            'price' => $price,
            'stock' => $stock,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);
    }

    public function test_guest_checkout_calculates_total_reserves_stock_and_is_idempotent(): void
    {
        $product = $this->createProduct(stock: 5, price: 100000);

        Coupon::query()->create([
            'code' => 'MILAD10',
            'discount_type' => DiscountType::PERCENTAGE,
            'discount_value' => 10,
            'minimum_purchase' => 100000,
            'maximum_discount' => 50000,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $payload = [
            'customer' => [
                'name' => 'Ahmad',
                'phone' => '081234567890',
                'email' => 'ahmad@example.com',
            ],
            'fulfillment_method' => 'pickup',
            'payment_method' => 'bank_transfer',
            'coupon_code' => 'MILAD10',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'quantity' => 2,
                    'price' => 1, // Tampered price from client must be ignored
                ],
            ],
        ];

        $headers = ['X-Idempotency-Key' => 'idem-checkout-001'];

        $res = $this->postJson('/api/v1/checkout', $payload, $headers);
        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.grand_total', 180000)
            ->assertJsonPath('data.order_status', OrderStatus::PENDING_PAYMENT->value)
            ->assertJsonPath('data.payment_status', PaymentStatus::UNPAID->value);

        $orderNumber = $res->json('data.order_number');
        $this->assertStringStartsWith('PNY-', $orderNumber);

        $product->refresh();
        $this->assertSame(5, $product->stock);
        $this->assertSame(2, $product->reserved_stock);
        $this->assertSame(3, $product->available_stock);

        // Duplicate double-click submission returns identical order without double reserving
        $res2 = $this->postJson('/api/v1/checkout', $payload, $headers);
        $res2->assertCreated()->assertJsonPath('data.order_number', $orderNumber);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(2, $product->fresh()->reserved_stock);
    }

    public function test_checkout_rejects_invalid_whatsapp_and_insufficient_stock(): void
    {
        $product = $this->createProduct(stock: 2, price: 100000);

        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Budi', 'phone' => '12345'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['customer.phone']);

        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Budi', 'phone' => '081234567890'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_expired_orders_release_reserved_stock(): void
    {
        $product = $this->createProduct(stock: 4, price: 75000);

        $res = $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Santri', 'phone' => '081299988877'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $order = Order::query()->where('order_number', $res->json('data.order_number'))->firstOrFail();
        $order->update(['expires_at' => now()->subMinute()]);

        $expiredCount = app(OrderService::class)->expireOverdueOrders();

        $this->assertSame(1, $expiredCount);
        $this->assertSame(OrderStatus::EXPIRED, $order->fresh()->order_status);
        $this->assertSame(0, $product->fresh()->reserved_stock);
        $this->assertSame(4, $product->fresh()->available_stock);
    }
}
