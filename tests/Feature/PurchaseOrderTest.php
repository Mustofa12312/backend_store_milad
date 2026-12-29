<?php

namespace Tests\Feature;

use App\Enums\InventoryTransactionType;
use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role): User
    {
        return User::query()->create([
            'name' => $role->label(),
            'email' => $role->value.'-'.uniqid().'@panyeppen.com',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_purchase_order_dp_settlement_and_goods_receiving_lifecycle(): void
    {
        Storage::fake('local');

        $category = Category::query()->create(['name' => 'Busana', 'slug' => 'busana', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Koko Heritage',
            'slug' => 'koko-heritage',
            'sku' => 'KOKO-01',
            'description' => 'Koko Milad',
            'price' => 200000,
            'stock' => 10,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'variant_name' => 'Ukuran',
            'variant_value' => 'L',
            'sku' => 'KOKO-01-L',
            'price_adjustment' => 0,
            'stock' => 10,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        $supplier = Supplier::query()->create([
            'code' => 'SUP-TEST-01',
            'name' => 'Konveksi Amanah',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $adminProduk = $this->createUser(UserRole::ADMIN_PRODUK);
        $adminKeuangan = $this->createUser(UserRole::ADMIN_KEUANGAN);
        $adminPesanan = $this->createUser(UserRole::ADMIN_PESANAN);

        // Role check: admin_pesanan cannot access PO endpoints
        Sanctum::actingAs($adminPesanan);
        $this->getJson('/api/v1/admin/purchase-orders')->assertForbidden();

        // admin_produk creates PO with DP 50% scheme
        Sanctum::actingAs($adminProduk);
        $createRes = $this->postJson('/api/v1/admin/purchase-orders', [
            'supplier_id' => $supplier->id,
            'payment_scheme' => PurchaseOrderPaymentScheme::DP->value,
            'dp_percentage' => 50,
            'shipping_cost' => 100000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'quantity_ordered' => 20,
                    'unit_cost' => 100000,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', PurchaseOrderStatus::DRAFT->value)
            ->assertJsonPath('data.payment_status', PurchaseOrderPaymentStatus::UNPAID->value);

        $poId = $createRes->json('data.id');
        $itemId = $createRes->json('data.items.0.id');
        $this->assertEquals(2100000, (float) $createRes->json('data.grand_total'));
        $this->assertEquals(1050000, (float) $createRes->json('data.dp_amount'));

        // admin_produk cannot approve or record payment
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/approve")->assertForbidden();
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/payments", [
            'payment_type' => 'dp',
            'amount' => 1050000,
        ])->assertForbidden();

        // admin_keuangan approves PO and records DP 50%
        Sanctum::actingAs($adminKeuangan);
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', PurchaseOrderStatus::APPROVED->value);

        $proofFile = UploadedFile::fake()->image('dp-transfer.jpg', 400, 600);
        $dpRes = $this->postJson("/api/v1/admin/purchase-orders/{$poId}/payments", [
            'payment_type' => PurchaseOrderPaymentType::DP->value,
            'payment_method' => 'bank_transfer',
            'amount' => 1050000,
            'reference_number' => 'TRF-DP-001',
            'proof' => $proofFile,
        ])->assertCreated()
            ->assertJsonPath('data.purchase_order.payment_status', PurchaseOrderPaymentStatus::DP_PAID->value);

        $dpPaymentId = $dpRes->json('data.payment.id');
        Storage::disk('local')->assertExists($dpRes->json('data.payment.proof_path'));
        $this->get("/api/v1/admin/purchase-order-payments/{$dpPaymentId}/proof")->assertOk();

        // Prevent overpaying beyond remaining balance
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/payments", [
            'payment_type' => PurchaseOrderPaymentType::SETTLEMENT->value,
            'amount' => 1500000,
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // admin_produk marks ordered & receives partial shipment (12 of 20)
        Sanctum::actingAs($adminProduk);
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/order")
            ->assertOk()
            ->assertJsonPath('data.status', PurchaseOrderStatus::ORDERED->value);

        // Over-receiving is blocked
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $itemId, 'quantity_received' => 25]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        // Receive 12 units -> PARTIAL_RECEIVED, stock increases from 10 -> 22
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/receive", [
            'delivery_note_number' => 'SJ-001',
            'items' => [['purchase_order_item_id' => $itemId, 'quantity_received' => 12]],
        ])->assertCreated()
            ->assertJsonPath('data.purchase_order.status', PurchaseOrderStatus::PARTIAL_RECEIVED->value);

        $this->assertSame(22, $product->fresh()->stock);
        $this->assertSame(22, $variant->fresh()->stock);

        // Cannot cancel once partial goods received
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/cancel")->assertStatus(422);

        // Receive remaining 8 units -> RECEIVED, stock increases from 22 -> 30
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/receive", [
            'delivery_note_number' => 'SJ-002',
            'items' => [['purchase_order_item_id' => $itemId, 'quantity_received' => 8]],
        ])->assertCreated()
            ->assertJsonPath('data.purchase_order.status', PurchaseOrderStatus::RECEIVED->value);

        $this->assertSame(30, $product->fresh()->stock);
        $this->assertSame(30, $variant->fresh()->stock);
        $this->assertSame(
            2,
            InventoryTransaction::query()
                ->where('purchase_order_id', $poId)
                ->where('type', InventoryTransactionType::IN)
                ->count()
        );

        // admin_keuangan records Pelunasan (settlement) -> PAID
        Sanctum::actingAs($adminKeuangan);
        $this->postJson("/api/v1/admin/purchase-orders/{$poId}/payments", [
            'payment_type' => PurchaseOrderPaymentType::SETTLEMENT->value,
            'payment_method' => 'bank_transfer',
            'amount' => 1050000,
            'reference_number' => 'TRF-PELUNASAN-002',
        ])->assertCreated()
            ->assertJsonPath('data.purchase_order.payment_status', PurchaseOrderPaymentStatus::PAID->value);

        // Printable PO PDF returns 200
        $this->get("/api/v1/admin/purchase-orders/{$poId}/pdf")->assertOk();

        // Super Admin has full access to PO reports (JSON, Excel, PDF) & dashboard metrics
        $superAdmin = $this->createUser(UserRole::SUPER_ADMIN);
        Sanctum::actingAs($superAdmin);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['active_purchase_orders', 'unpaid_po_balance']]);

        $this->getJson('/api/v1/admin/reports/purchase-orders')
            ->assertOk()
            ->assertJsonPath('data.total_po', 1)
            ->assertJsonPath('data.total_remaining', 0);

        $this->get('/api/v1/admin/reports/purchase-orders?format=xlsx')->assertOk();
        $this->get('/api/v1/admin/reports/purchase-orders?format=pdf')->assertOk();
    }

    public function test_super_admin_filament_pages_render_cleanly(): void
    {
        $superAdmin = $this->createUser(UserRole::SUPER_ADMIN);
        $this->actingAs($superAdmin);

        foreach ([
            '/admin/reports',
            '/admin/store-settings',
            '/admin/suppliers/create',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        if (extension_loaded('intl')) {
            foreach ([
                '/admin',
                '/admin/categories',
                '/admin/products',
                '/admin/products/create',
                '/admin/orders',
                '/admin/payments',
                '/admin/coupons',
                '/admin/inventory-transactions',
                '/admin/suppliers',
                '/admin/purchase-orders',
                '/admin/purchase-orders/create',
                '/admin/purchase-order-payments',
                '/admin/users',
            ] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }
}
