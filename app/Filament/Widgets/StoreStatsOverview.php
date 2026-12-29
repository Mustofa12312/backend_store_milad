<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalRevenue = (float) Order::query()
            ->where('payment_status', PaymentStatus::PAID)
            ->sum('grand_total');

        $totalOrders = Order::query()->count();
        $pendingPayment = Order::query()->where('order_status', OrderStatus::PENDING_PAYMENT)->count();
        $waitingVerification = Order::query()->where('order_status', OrderStatus::WAITING_VERIFICATION)->count();
        $processing = Order::query()->where('order_status', OrderStatus::PROCESSING)->count();
        $totalProducts = Product::query()->count();
        $lowStock = Product::query()->whereRaw('(stock - reserved_stock) <= min_stock_threshold')->count();
        $openPoCount = PurchaseOrder::query()
            ->whereNotIn('status', [PurchaseOrderStatus::RECEIVED, PurchaseOrderStatus::CANCELLED])
            ->count();
        $poUnpaidBalance = (float) PurchaseOrder::query()
            ->where('status', '!=', PurchaseOrderStatus::CANCELLED)
            ->where('payment_status', '!=', PurchaseOrderPaymentStatus::PAID)
            ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as balance')
            ->value('balance');

        return [
            Stat::make('Total Omzet (Lunas)', 'Rp '.number_format($totalRevenue, 0, ',', '.'))
                ->description("{$totalOrders} total transaksi")
                ->color('success'),
            Stat::make('Menunggu Verifikasi', (string) $waitingVerification)
                ->description("{$pendingPayment} menunggu pembayaran")
                ->color($waitingVerification > 0 ? 'warning' : 'gray'),
            Stat::make('Pesanan Diproses', (string) $processing)
                ->description('Siap dikemas atau diambil')
                ->color('info'),
            Stat::make('Total Produk', (string) $totalProducts)
                ->description("{$lowStock} produk stok menipis")
                ->color($lowStock > 0 ? 'danger' : 'success'),
            Stat::make('Purchase Order Aktif', (string) $openPoCount)
                ->description('Sisa tagihan: Rp '.number_format($poUnpaidBalance, 0, ',', '.'))
                ->color($openPoCount > 0 ? 'warning' : 'gray'),
        ];
    }
}
