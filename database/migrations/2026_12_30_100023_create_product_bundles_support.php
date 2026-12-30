<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_bundle')->default(false)->after('is_featured')->index();
            $table->string('bundle_label', 60)->nullable()->after('is_bundle');
        });

        Schema::create('product_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('item_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('item_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('item_name');
            $table->decimal('item_price', 12, 2)->nullable();
            $table->integer('quantity')->default(1);
            $table->string('notes', 180)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['bundle_product_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_bundle_items');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_bundle', 'bundle_label']);
        });
    }
};
