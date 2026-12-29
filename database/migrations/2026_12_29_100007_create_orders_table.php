<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 50)->nullable();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->index();
            $table->string('customer_email')->nullable();
            $table->string('fulfillment_method', 30);
            $table->text('shipping_address')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->string('order_status', 40)->default(OrderStatus::PENDING_PAYMENT->value)->index();
            $table->string('payment_status', 40)->default(PaymentStatus::UNPAID->value)->index();
            $table->text('notes')->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->string('shipping_courier', 100)->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->boolean('stock_deducted')->default(false);
            $table->boolean('stock_released')->default(false);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
