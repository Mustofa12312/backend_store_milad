<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $totalRevenue = (float) Order::query()
            ->where('payment_status', PaymentStatus::PAID)
            ->sum('grand_total');

        $totalTransactions = Order::query()->count();
        $pendingPayment = Order::query()->where('order_status', OrderStatus::PENDING_PAYMENT)->count();
        $waitingVerification = Order::query()->where('order_status', OrderStatus::WAITING_VERIFICATION)->count();
        $processing = Order::query()->where('order_status', OrderStatus::PROCESSING)->count();
        $totalProducts = Product::query()->count();
        $lowStockProducts = Product::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('is_preorder', false)
                    ->orWhere('preorder_mode', 'when_out_of_stock');
            })
            ->whereRaw('(stock - reserved_stock) <= min_stock_threshold')
            ->count();
        $activePurchaseOrders = PurchaseOrder::query()
            ->whereNotIn('status', [PurchaseOrderStatus::RECEIVED, PurchaseOrderStatus::CANCELLED])
            ->count();
        $unpaidPoBalance = (float) PurchaseOrder::query()
            ->where('status', '!=', PurchaseOrderStatus::CANCELLED)
            ->where('payment_status', '!=', PurchaseOrderPaymentStatus::PAID)
            ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as balance')
            ->value('balance');

        return response()->json([
            'success' => true,
            'data' => [
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'pending_payment' => $pendingPayment,
                'waiting_verification' => $waitingVerification,
                'processing' => $processing,
                'total_products' => $totalProducts,
                'low_stock_products' => $lowStockProducts,
                'active_purchase_orders' => $activePurchaseOrders,
                'unpaid_po_balance' => $unpaidPoBalance,
            ],
        ]);
    }
}
