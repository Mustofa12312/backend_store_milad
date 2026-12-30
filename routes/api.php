<?php

use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminInventoryController;
use App\Http\Controllers\Api\V1\Admin\AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\AdminProductController;
use App\Http\Controllers\Api\V1\Admin\AdminPurchaseOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminSettingController;
use App\Http\Controllers\Api\V1\Admin\AdminSupplierController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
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
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        // Orders
        Route::middleware('role:super_admin,admin_pesanan,admin_keuangan')->group(function () {
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
            Route::get('/orders/{id}/invoice', [AdminOrderController::class, 'invoice']);
            Route::get('/orders/{id}/label', [AdminOrderController::class, 'label']);
        });

        Route::middleware('role:super_admin,admin_pesanan')->group(function () {
            Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
        });

        // Payments & Financial Reports
        Route::middleware('role:super_admin,admin_keuangan')->group(function () {
            Route::get('/payments', [AdminPaymentController::class, 'index']);
            Route::post('/payments/{id}/verify', [AdminPaymentController::class, 'verify']);
            Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject']);
            Route::get('/payments/{id}/proof', [AdminPaymentController::class, 'viewProof']);
            Route::get('/reports/sales', [AdminReportController::class, 'sales']);
            Route::get('/reports/purchase-orders', [AdminReportController::class, 'purchaseOrders']);
            Route::get('/coupons', [AdminCouponController::class, 'index']);
            Route::post('/coupons', [AdminCouponController::class, 'store']);
            Route::patch('/coupons/{id}', [AdminCouponController::class, 'update']);
            Route::delete('/coupons/{id}', [AdminCouponController::class, 'destroy']);
        });

        // Catalog, Inventory & Suppliers / PO
        Route::middleware('role:super_admin,admin_produk,admin_keuangan')->group(function () {
            Route::get('/reports/inventory', [AdminReportController::class, 'inventory']);
            Route::get('/categories', [AdminCategoryController::class, 'index']);
            Route::get('/products', [AdminProductController::class, 'index']);
            Route::get('/inventory-transactions', [AdminInventoryController::class, 'index']);
            Route::get('/suppliers', [AdminSupplierController::class, 'index']);
            Route::get('/purchase-orders', [AdminPurchaseOrderController::class, 'index']);
            Route::get('/purchase-orders/{id}', [AdminPurchaseOrderController::class, 'show']);
            Route::get('/purchase-orders/{id}/pdf', [AdminPurchaseOrderController::class, 'pdf']);
        });

        Route::middleware('role:super_admin,admin_produk')->group(function () {
            Route::post('/categories', [AdminCategoryController::class, 'store']);
            Route::patch('/categories/{id}', [AdminCategoryController::class, 'update']);
            Route::post('/categories/{id}/image', [AdminCategoryController::class, 'uploadImage']);
            Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy']);
            Route::post('/products', [AdminProductController::class, 'store']);
            Route::patch('/products/{id}', [AdminProductController::class, 'update']);
            Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
            Route::post('/products/{id}/adjust-stock', [AdminProductController::class, 'adjustStock']);
            Route::post('/products/{id}/images', [AdminProductController::class, 'uploadImage']);
            Route::patch('/products/{id}/images/{imageId}/primary', [AdminProductController::class, 'setPrimaryImage']);
            Route::delete('/products/{id}/images/{imageId}', [AdminProductController::class, 'deleteImage']);
            Route::post('/products/{id}/variants', [AdminProductController::class, 'storeVariant']);
            Route::patch('/products/{id}/variants/{variantId}', [AdminProductController::class, 'updateVariant']);
            Route::delete('/products/{id}/variants/{variantId}', [AdminProductController::class, 'deleteVariant']);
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

        // Super Admin Only (Settings & User Management)
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/settings', [AdminSettingController::class, 'index']);
            Route::patch('/settings', [AdminSettingController::class, 'update']);
            Route::post('/settings/qris-image', [AdminSettingController::class, 'uploadQrisImage']);
            Route::put('/settings/qris-payload', [AdminSettingController::class, 'saveQrisPayload']);
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::patch('/users/{id}', [AdminUserController::class, 'update']);
        });
    });
});
