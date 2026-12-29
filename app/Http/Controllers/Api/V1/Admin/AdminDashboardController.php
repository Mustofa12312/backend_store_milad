<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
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
            ->whereRaw('(stock - reserved_stock) <= min_stock_threshold')
            ->count();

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
            ],
        ]);
    }
}
