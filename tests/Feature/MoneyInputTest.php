<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MoneyInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]));
    }

    private function product(): Product
    {
        $category = Category::query()->create(['name' => 'Kaos', 'slug' => 'kaos', 'is_active' => true]);

        return Product::query()->create([
            'category_id' => $category->id, 'name' => 'Kaos', 'slug' => 'kaos', 'sku' => 'K1', 'description' => 'd',
            'price' => 650000, 'discount_price' => 87500, 'stock' => 5, 'is_active' => true,
        ]);
    }

    public function test_amounts_convert_both_ways_without_losing_value(): void
    {
        foreach ([
            '87500.00' => '87.500', '87500' => '87.500', '87.500' => '87.500', '1.250.000' => '1.250.000',
            '0' => '0', '0.00' => '0', '999' => '999', '-15000.00' => '-15.000', '33333.33' => '33.333,33', '12.5' => '12,50',
        ] as $in => $shown) {
            $this->assertSame($shown, Rupiah::format((string) $in));
            $this->assertSame(Rupiah::parse((string) $in), Rupiah::parse($shown));
        }
        $this->assertNull(Rupiah::parse(''));
        $this->assertSame('abc', Rupiah::parse('abc'));
    }

    public function test_product_price_is_shown_with_dots_and_saved_exactly(): void
    {
        $product = $this->product();

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSet('data.price', '650.000')
            ->assertSet('data.discount_price', '87.500')
            ->call('save')->assertHasNoFormErrors();
        $this->assertEquals(650000, $product->fresh()->price);
        $this->assertEquals(87500, $product->fresh()->discount_price);

        // Same strings the browser mask sends.
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->set('data.price', '1.250.000')->set('data.discount_price', '999.000')
            ->call('save')->assertHasNoFormErrors();
        $this->assertEquals(1250000, $product->fresh()->price);
        $this->assertEquals(999000, $product->fresh()->discount_price);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->set('data.discount_price', '1.250.000')
            ->call('save')->assertHasFormErrors(['discount_price']);
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->set('data.price', 'abc')
            ->call('save')->assertHasFormErrors(['price']);
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->set('data.discount_price', '')
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull($product->fresh()->discount_price);
    }

    public function test_quick_purchase_order_uses_the_real_unit_cost(): void
    {
        $product = $this->product();
        $supplier = Supplier::query()->create(['name' => 'S', 'code' => 'S1', 'phone' => '0811', 'is_active' => true]);

        Livewire::test(ListProducts::class)
            ->callTableAction('quick_po', $product, [
                'supplier_id' => $supplier->id, 'quantity_ordered' => 10, 'unit_cost' => '45.000',
            ])->assertHasNoTableActionErrors();

        $this->assertEquals(450000, PurchaseOrder::query()->firstOrFail()->subtotal);
    }

    public function test_coupon_value_works_for_rupiah_and_percentage(): void
    {
        $coupon = Coupon::query()->create([
            'code' => 'A', 'discount_type' => 'fixed', 'discount_value' => 25000, 'minimum_purchase' => 100000,
            'starts_at' => now(), 'expires_at' => now()->addDay(), 'is_active' => true,
        ]);

        Livewire::test(EditCoupon::class, ['record' => $coupon->id])
            ->assertSet('data.discount_value', '25.000')
            ->set('data.discount_value', '50.000')->call('save')->assertHasNoFormErrors();
        $this->assertEquals(50000, $coupon->fresh()->discount_value);

        Livewire::test(EditCoupon::class, ['record' => $coupon->id])
            ->set('data.discount_type', 'percentage')->call('save')->assertHasFormErrors(['discount_value'])
            ->set('data.discount_value', '12.5')->call('save')->assertHasNoFormErrors();
        $this->assertEquals(12.5, $coupon->fresh()->discount_value);
    }

    public function test_shipping_rate_setting_is_stored_as_a_plain_number(): void
    {
        Setting::setValue('shipping_flat_rate', '15000', 'fulfillment');

        Livewire::test(StoreSettings::class)
            ->assertSet('shipping_flat_rate', '15.000')
            ->set('store_name', 'Toko')->set('store_whatsapp', '628123456789')
            ->set('shipping_flat_rate', '25.000')
            ->call('save')->assertHasNoErrors()
            ->assertSet('shipping_flat_rate', '25.000');

        $this->assertSame('25000', Setting::getValue('shipping_flat_rate'));
    }

    public function test_public_price_filter_compares_numbers(): void
    {
        $this->product(); // sells at 87.500

        $this->getJson('/api/v1/products?min_price=60000&max_price=100000')->assertOk()->assertJsonFragment(['sku' => 'K1']);
        $this->getJson('/api/v1/products?min_price=90000')->assertOk()->assertJsonMissing(['sku' => 'K1']);
        $this->getJson('/api/v1/products?max_price=9000')->assertOk()->assertJsonMissing(['sku' => 'K1']);
    }
}
