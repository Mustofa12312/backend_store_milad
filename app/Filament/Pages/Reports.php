<?php

namespace App\Filament\Pages;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;

class Reports extends Page
{
    protected static ?string $navigationLabel = 'Laporan & Ekspor';

    protected static ?string $title = 'Laporan Penjualan & Stok';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected string $view = 'filament.pages.reports';

    public string $period = 'monthly';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_KEUANGAN]) ?? false;
    }

    public function getSummaryProperty(): array
    {
        $orders = app(ReportExportService::class)->getSalesData($this->period, $this->fromDate, $this->toDate);
        $paid = $orders->where('payment_status', PaymentStatus::PAID);

        return [
            'total_orders' => $orders->count(),
            'paid_orders' => $paid->count(),
            'unpaid_orders' => $orders->where('payment_status', PaymentStatus::UNPAID)->count(),
            'revenue' => (float) $paid->sum('grand_total'),
            'top_products' => Product::query()->orderByDesc('sold_count')->limit(5)->get(),
        ];
    }

    public function downloadSalesExcel(): Response
    {
        return app(ReportExportService::class)->exportSalesExcel($this->period, $this->fromDate, $this->toDate);
    }

    public function downloadSalesPdf(): Response
    {
        return app(ReportExportService::class)->exportSalesPdf($this->period, $this->fromDate, $this->toDate);
    }

    public function downloadInventoryExcel(): Response
    {
        return app(ReportExportService::class)->exportInventoryExcel();
    }

    public function downloadInventoryPdf(): Response
    {
        return app(ReportExportService::class)->exportInventoryPdf();
    }
}
