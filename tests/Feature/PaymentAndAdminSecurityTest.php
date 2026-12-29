<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentAndAdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): array
    {
        $cat = Category::query()->create(['name' => 'Kitab', 'slug' => 'kitab', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $cat->id,
            'name' => 'Kitab Turats',
            'slug' => 'kitab-turats',
            'sku' => 'KTB-01',
            'description' => 'Kitab resmi',
            'price' => 120000,
            'stock' => 10,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        $res = $this->postJson('/api/v1/checkout', [
            'customer' => [
                'name' => 'Zaid',
                'phone' => '081311223344',
                'email' => 'zaid@example.com',
            ],
            'fulfillment_method' => 'shipping',
            'shipping_address' => 'Jl. Pesantren No. 12, Pamekasan, Jawa Timur 69362',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $order = Order::query()->where('order_number', $res->json('data.order_number'))->with('payment')->firstOrFail();

        return [$order, $product];
    }

    public function test_tracking_requires_matching_phone_and_hides_private_fields(): void
    {
        [$order] = $this->createOrder();

        // Mismatched phone denied
        $this->getJson("/api/v1/orders/{$order->order_number}?phone=089999999999")
            ->assertNotFound();

        // Matching phone succeeds and hides address & email
        $resp = $this->getJson("/api/v1/orders/{$order->order_number}?phone=+6281311223344")
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonMissingPath('data.shipping_address')
            ->assertJsonMissingPath('data.customer_email');

        // Invoice download requires matching phone
        $this->get("/api/v1/orders/{$order->order_number}/invoice?phone=089999999999")
            ->assertForbidden();

        $this->get("/api/v1/orders/{$order->order_number}/invoice?phone=081311223344")
            ->assertOk();
    }

    public function test_payment_proof_upload_security_and_admin_verification_flow(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [$order, $product] = $this->createOrder();

        // Reject executable/invalid file type
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->postJson("/api/v1/orders/{$order->order_number}/payment-proof", [
            'phone' => '081311223344',
            'proof' => $badFile,
        ])->assertStatus(422)->assertJsonValidationErrors(['proof']);

        // Accept valid image stored privately on local disk
        $goodFile = UploadedFile::fake()->image('bukti.jpg', 600, 800);
        $this->postJson("/api/v1/orders/{$order->order_number}/payment-proof", [
            'phone' => '081311223344',
            'payment_method' => 'bank_transfer',
            'proof' => $goodFile,
        ])->assertOk()->assertJsonPath('data.payment_status', PaymentStatus::WAITING_VERIFICATION->value);

        $payment = $order->payment->fresh();
        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);

        // Unauthenticated admin access blocked
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/verify")->assertUnauthorized();

        // Role check: admin_produk cannot verify payment
        $adminProduk = User::query()->create([
            'name' => 'Admin Produk',
            'email' => 'produk-test@panyeppen.com',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::ADMIN_PRODUK,
            'is_active' => true,
        ]);
        Sanctum::actingAs($adminProduk);
        $this->postJson("/api/v1/admin/payments/{$payment->id}/verify")->assertForbidden();

        // admin_keuangan can verify payment & deduct reserved stock once
        $adminKeuangan = User::query()->create([
            'name' => 'Admin Keuangan',
            'email' => 'keuangan-test@panyeppen.com',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::ADMIN_KEUANGAN,
            'is_active' => true,
        ]);
        Sanctum::actingAs($adminKeuangan);

        $this->postJson("/api/v1/admin/payments/{$payment->id}/verify", ['notes' => 'Mutasi cocok'])
            ->assertOk();

        $order->refresh();
        $product->refresh();
        $this->assertSame(PaymentStatus::PAID, $order->payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->order_status);
        $this->assertSame(8, $product->stock);
        $this->assertSame(0, $product->reserved_stock);
        $this->assertSame(2, $product->sold_count);

        // Prevent double verification
        $this->postJson("/api/v1/admin/payments/{$payment->id}/verify")
            ->assertStatus(422);

        // Authorized proof view & reports work
        $this->get("/api/v1/admin/payments/{$payment->id}/proof")->assertOk();
        $this->getJson('/api/v1/admin/reports/sales')->assertOk();
        $this->get('/api/v1/admin/reports/sales?format=xlsx')->assertOk();
        $this->get('/api/v1/admin/reports/sales?format=pdf')->assertOk();
    }

    public function test_upload_proof_rejects_overdue_unpaid_order(): void
    {
        Storage::fake('local');

        [$order] = $this->createOrder();
        $order->update(['expires_at' => now()->subMinute()]);

        $file = UploadedFile::fake()->image('bukti-telat.jpg', 400, 400);
        $this->postJson("/api/v1/orders/{$order->order_number}/payment-proof", [
            'phone' => '081311223344',
            'proof' => $file,
        ])->assertStatus(422)->assertJsonValidationErrors(['order']);
    }
}
