<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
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
        ];
    }
}
