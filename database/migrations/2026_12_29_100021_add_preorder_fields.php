<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_preorder')->default(false)->after('is_featured')->index();
            $table->string('preorder_estimate', 150)->nullable()->after('is_preorder');
            $table->integer('preorder_quota')->nullable()->after('preorder_estimate');
            $table->integer('preorder_count')->default(0)->after('preorder_quota');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_preorder')->default(false)->after('payment_status')->index();
            $table->string('preorder_estimate', 150)->nullable()->after('is_preorder');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('is_preorder')->default(false)->after('subtotal');
            $table->string('preorder_estimate', 150)->nullable()->after('is_preorder');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['is_preorder', 'preorder_estimate']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['is_preorder', 'preorder_estimate']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_preorder', 'preorder_estimate', 'preorder_quota', 'preorder_count']);
        });
    }
};
