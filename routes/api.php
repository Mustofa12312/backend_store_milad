<?php

use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\AdminPurchaseOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminSupplierController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\OrderTrackingController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\StoreConfigController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Store Config & Catalog
    Route::get('/store-config', StoreConfigController::class);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/featured', [ProductController::class, 'featured']);
    Route::get('/products/best-sellers', [ProductController::class, 'bestSellers']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}/products', [CategoryController::class, 'products']);

    // Promotions
    Route::post('/coupons/validate', [CouponController::class, 'validateCode'])
        ->middleware('throttle:30,1');

    // Guest Checkout & Order Tracking
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware('throttle:15,1');

    Route::get('/orders/{orderNumber}', [OrderTrackingController::class, 'show'])
        ->middleware('throttle:20,1');

    Route::post('/orders/{orderNumber}/payment-proof', [OrderTrackingController::class, 'uploadProof'])
        ->middleware('throttle:15,1');

    Route::get('/orders/{orderNumber}/invoice', [OrderTrackingController::class, 'invoice'])
        ->middleware('throttle:20,1');

    // Admin API Authentication
    Route::post('/admin/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1');

    // Protected Admin API
    Route::prefix('admin')->middleware(['auth:sanctum', 'role:super_admin,admin_produk,admin_pesanan,admin_keuangan'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::middleware('role:super_admin,admin_pesanan,admin_keuangan')->group(function () {
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
        });

        Route::middleware('role:super_admin,admin_pesanan')->group(function () {
            Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
        });

        Route::middleware('role:super_admin,admin_keuangan')->group(function () {
            Route::post('/payments/{id}/verify', [AdminPaymentController::class, 'verify']);
            Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject']);
            Route::get('/payments/{id}/proof', [AdminPaymentController::class, 'viewProof']);
            Route::get('/reports/sales', [AdminReportController::class, 'sales']);
            Route::get('/reports/purchase-orders', [AdminReportController::class, 'purchaseOrders']);
        });

        Route::middleware('role:super_admin,admin_produk,admin_keuangan')->group(function () {
            Route::get('/reports/inventory', [AdminReportController::class, 'inventory']);
            Route::get('/suppliers', [AdminSupplierController::class, 'index']);
            Route::get('/purchase-orders', [AdminPurchaseOrderController::class, 'index']);
            Route::get('/purchase-orders/{id}', [AdminPurchaseOrderController::class, 'show']);
            Route::get('/purchase-orders/{id}/pdf', [AdminPurchaseOrderController::class, 'pdf']);
        });

        Route::middleware('role:super_admin,admin_produk')->group(function () {
            Route::post('/suppliers', [AdminSupplierController::class, 'store']);
            Route::patch('/suppliers/{id}', [AdminSupplierController::class, 'update']);
            Route::post('/purchase-orders', [AdminPurchaseOrderController::class, 'store']);
            Route::post('/purchase-orders/{id}/order', [AdminPurchaseOrderController::class, 'markOrdered']);
            Route::post('/purchase-orders/{id}/receive', [AdminPurchaseOrderController::class, 'receiveGoods']);
            Route::post('/purchase-orders/{id}/cancel', [AdminPurchaseOrderController::class, 'cancel']);
        });

        Route::middleware('role:super_admin,admin_keuangan')->group(function () {
            Route::post('/purchase-orders/{id}/approve', [AdminPurchaseOrderController::class, 'approve']);
            Route::post('/purchase-orders/{id}/payments', [AdminPurchaseOrderController::class, 'recordPayment']);
            Route::get('/purchase-order-payments/{paymentId}/proof', [AdminPurchaseOrderController::class, 'viewPaymentProof']);
        });
    });
});
