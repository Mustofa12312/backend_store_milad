<?php

use App\Http\Controllers\SeoController;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderPayment;
use App\Services\ReportExportService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'status' => 'ok',
        'api' => url('/api/v1'),
        'panel' => url('/panel'),
    ]);
});

Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);

// Authorized Admin downloads for Filament (session-authenticated + role-checked)
Route::middleware(['auth', 'role:super_admin,admin_produk,admin_pesanan,admin_keuangan'])->prefix('admin-files')->group(function () {
    Route::middleware('role:super_admin,admin_keuangan')->group(function () {
        Route::get('/payments/{payment}/proof', function (Payment $payment) {
            abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

            return Storage::disk('local')->response($payment->proof_path);
        })->name('admin.payment.proof');

        Route::get('/purchase-order-payments/{purchaseOrderPayment}/proof', function (PurchaseOrderPayment $purchaseOrderPayment) {
            abort_unless($purchaseOrderPayment->proof_path && Storage::disk('local')->exists($purchaseOrderPayment->proof_path), 404);

            return Storage::disk('local')->response($purchaseOrderPayment->proof_path);
        })->name('admin.purchase-order.payment-proof');
    });

    Route::middleware('role:super_admin,admin_pesanan,admin_keuangan')->group(function () {
        Route::get('/orders/{order}/invoice', function (Order $order, ReportExportService $exportService) {
            return $exportService->streamInvoicePdf($order);
        })->name('admin.order.invoice');

        Route::get('/orders/{order}/label', function (Order $order, ReportExportService $exportService) {
            return $exportService->streamShippingLabelPdf($order);
        })->name('admin.order.label');
    });

    Route::middleware('role:super_admin,admin_produk,admin_keuangan')->group(function () {
        Route::get('/purchase-orders/{purchaseOrder}/pdf', function (PurchaseOrder $purchaseOrder, ReportExportService $exportService) {
            return $exportService->streamPurchaseOrderPdf($purchaseOrder);
        })->name('admin.purchase-order.pdf');
    });
});
