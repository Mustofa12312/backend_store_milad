<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\PurchaseOrders\Pages\EditPurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PurchaseOrderService;
use App\Services\ReportExportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role = UserRole::SUPER_ADMIN): User
    {
        return User::query()->create([
            'name' => $role->label(),
            'email' => uniqid().'@panyeppen.com',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function product(int $stock = 10): Product
    {
        $category = Category::query()->create(['name' => 'Suvenir', 'slug' => 'c-'.uniqid(), 'is_active' => true]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Milad',
            'slug' => 'p-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'description' => 'Kaos resmi',
            'price' => 100000,
            'stock' => $stock,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);
    }

    private function variant(Product $product, int $stock, string $value = 'L'): ProductVariant
    {
        return ProductVariant::query()->create([
            'product_id' => $product->id,
            'variant_name' => 'Ukuran',
            'variant_value' => $value,
            'sku' => 'VAR-'.uniqid(),
            'price_adjustment' => 0,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    private function order(Product $product, array $extra = []): Order
    {
        $number = $this->postJson('/api/v1/checkout', array_replace_recursive([
            'customer' => ['name' => 'Zaid', 'phone' => '081311223344'],
            'fulfillment_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ], $extra))->assertCreated()->json('data.order_number');

        return Order::query()->where('order_number', $number)->with('payment')->firstOrFail();
    }

    private function purchaseOrder(Product $product, User $admin): PurchaseOrder
    {
        $supplier = Supplier::query()->create(['code' => uniqid(), 'name' => 'Konveksi', 'phone' => '0812', 'is_active' => true]);

        return app(PurchaseOrderService::class)->create([
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'quantity_ordered' => 5, 'unit_cost' => 1000]],
        ], $admin);
    }

    public function test_categories_endpoint_survives_a_warm_serialized_cache(): void
    {
        config(['cache.default' => 'database']);
        $this->product();

        $first = $this->getJson('/api/v1/categories')->assertOk()->json();
        $this->assertSame(1, $first['data'][0]['products_count']);
        $this->assertSame($first, $this->getJson('/api/v1/categories')->assertOk()->json());
    }

    public function test_rejecting_payment_cannot_revive_a_cancelled_order(): void
    {
        $order = $this->order($this->product());
        app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);

        try {
            app(PaymentService::class)->reject($order->payment, $this->user(), 'Bukti tidak valid');
            $this->fail('Reject should have been refused.');
        } catch (ValidationException) {
        }

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->order_status);
    }

    public function test_rejected_order_gets_a_new_window_and_then_expires(): void
    {
        $product = $this->product();
        $order = $this->order($product);
        $order->update(['expires_at' => now()->subHour()]);

        app(PaymentService::class)->reject($order->payment, $this->user(), 'Bukti buram');
        $this->assertTrue($order->fresh()->expires_at->isFuture());
        $this->assertSame(0, app(OrderService::class)->expireOverdueOrders());

        $this->travel(25)->hours();
        Storage::fake('local');
        $this->postJson("/api/v1/orders/{$order->order_number}/payment-proof", [
            'phone' => '081311223344',
            'proof' => UploadedFile::fake()->image('telat.jpg'),
        ])->assertStatus(422);

        $this->assertSame(1, app(OrderService::class)->expireOverdueOrders());
        $this->assertSame(0, $product->fresh()->reserved_stock);
    }

    public function test_voucher_quota_returns_once_when_order_is_cancelled(): void
    {
        $coupon = Coupon::query()->create([
            'code' => 'SEKALI', 'discount_type' => DiscountType::FIXED, 'discount_value' => 5000,
            'minimum_purchase' => 0, 'usage_limit' => 1, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDay(),
        ]);
        $product = $this->product();
        $order = $this->order($product, ['coupon_code' => 'SEKALI']);
        $this->assertSame(1, $coupon->fresh()->used_count);

        app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
        app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
        $this->assertSame(0, $coupon->fresh()->used_count);

        $this->order($product, ['coupon_code' => 'SEKALI']);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_paid_order_cannot_go_back_and_cancelled_paid_order_is_not_revenue(): void
    {
        $admin = $this->user();
        $order = $this->order($this->product());
        app(PaymentService::class)->verify($order->payment, $admin);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'PENDING_PAYMENT'])
            ->assertStatus(422);
        $this->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.total_revenue', 200000);

        app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
        $this->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.total_revenue', 0);
        $this->getJson('/api/v1/admin/reports/sales')->assertJsonPath('data.total_revenue', 0);
    }

    public function test_sales_report_days_follow_wib(): void
    {
        $order = $this->order($this->product());
        // 30 Dec 02:00 WIB is still 29 Dec in UTC.
        $order->forceFill(['created_at' => '2026-12-29 19:00:00'])->save();

        $service = app(ReportExportService::class);
        $this->assertCount(1, $service->getSalesData('monthly', '2026-12-30', '2026-12-30'));
        $this->assertCount(0, $service->getSalesData('monthly', '2026-12-29', '2026-12-29'));
    }

    public function test_sales_excel_does_not_turn_customer_names_into_formulas(): void
    {
        $this->order($this->product(), ['customer' => ['name' => '=1+1']]);
        $file = app(ReportExportService::class)->exportSalesExcel()->getFile()->getPathname();

        // Read the raw sheet: OpenSpout's own reader reports any "=" string as a formula.
        $zip = new \ZipArchive;
        $zip->open($file);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml').$zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($file);

        $this->assertStringContainsString('=1+1', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
    }

    public function test_variant_stock_changes_are_logged_and_need_a_variant(): void
    {
        $product = $this->product(10);
        $variant = $this->variant($product, 10);
        $this->actingAs($this->user(), 'sanctum');

        $this->postJson("/api/v1/admin/products/{$product->id}/adjust-stock", [
            'type' => InventoryTransactionType::IN->value, 'quantity' => 5, 'note' => 'Tanpa varian',
        ])->assertStatus(422)->assertJsonValidationErrors('product_variant_id');

        $this->patchJson("/api/v1/admin/products/{$product->id}/variants/{$variant->id}", ['stock' => 25])->assertOk();
        $this->assertSame(25, $product->fresh()->stock);
        $this->assertSame(1, InventoryTransaction::query()->where('product_variant_id', $variant->id)->count());
    }

    public function test_seeder_can_be_rerun_without_resetting_password_or_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'superadmin@panyeppen.com')->firstOrFail();
        $admin->update(['password' => 'RahasiaBaru99']);
        Setting::setValue('store_whatsapp', '628123', 'general');

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('RahasiaBaru99', $admin->fresh()->password));
        $this->assertSame('628123', Setting::getValue('store_whatsapp'));
    }

    public function test_last_super_admin_and_coupon_and_po_status_guards(): void
    {
        $admin = $this->user();
        $this->actingAs($admin, 'sanctum');

        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['is_active' => false])->assertStatus(422);

        $this->postJson('/api/v1/admin/coupons', [
            'code' => 'LEBIH', 'discount_type' => 'percentage', 'discount_value' => 150, 'minimum_purchase' => 0,
            'starts_at' => '2026-12-01', 'expires_at' => '2026-12-31',
        ])->assertStatus(422)->assertJsonValidationErrors('discount_value');

        $this->postJson('/api/v1/admin/purchase-orders', ['status' => PurchaseOrderStatus::APPROVED->value])
            ->assertJsonValidationErrors('status');
    }

    public function test_filament_receive_goods_adds_stock(): void
    {
        $admin = $this->user();
        $product = $this->product(1);
        $po = $this->purchaseOrder($product, $admin);
        app(PurchaseOrderService::class)->approve($po, $admin);

        $this->actingAs($admin);
        Livewire::test(ListPurchaseOrders::class)
            ->mountTableAction('receive_goods', $po)
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_filament_product_form_cannot_overwrite_stock(): void
    {
        $this->actingAs($this->user());
        $product = $this->product(10);
        $variant = $this->variant($product, 10);

        $page = Livewire::test(EditProduct::class, ['record' => $product->id]);
        // A sale happens while the form is open.
        $variant->update(['stock' => 7]);
        $product->update(['stock' => 7]);
        $page->fillForm(['name' => 'Kaos Baru'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Kaos Baru', $product->fresh()->name);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(7, $product->fresh()->stock);

        Livewire::test(ListProducts::class)
            ->callTableAction('adjust_stock', $product, [
                'product_variant_id' => $variant->id, 'type' => InventoryTransactionType::IN->value,
                'quantity' => 3, 'note' => 'Restok',
            ])->assertHasNoTableActionErrors();
        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_filament_blocks_destructive_edits(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        $product = $this->product();
        $order = $this->order($product);
        $po = $this->purchaseOrder($product, $admin);

        Livewire::test(EditOrder::class, ['record' => $order->id])->assertActionDoesNotExist('delete');
        Livewire::test(EditProduct::class, ['record' => $product->id])->assertActionHidden('delete');
        Livewire::test(EditUser::class, ['record' => $admin->id])
            ->assertActionHidden('delete')
            ->fillForm(['is_active' => false])
            ->call('save');
        $this->assertTrue($admin->fresh()->is_active);

        Livewire::test(EditPurchaseOrder::class, ['record' => $po->id])
            ->fillForm(['shipping_cost' => 500])->call('save')->assertHasNoFormErrors();
        $this->assertEquals(5500, $po->fresh()->grand_total);

        app(PurchaseOrderService::class)->approve($po, $admin);
        Livewire::test(EditPurchaseOrder::class, ['record' => $po->id])
            ->assertActionHidden('delete')
            ->set('data.shipping_cost', 999999)->call('save');
        $this->assertEquals(5500, $po->fresh()->grand_total);
    }
}
