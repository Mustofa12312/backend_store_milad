<?php

namespace App\Filament\Pages;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;
use UnitEnum;

class Reports extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Laporan & Sistem';

    protected static ?string $navigationLabel = 'Laporan & Ekspor';

    protected static ?string $title = 'Laporan Penjualan, Stok & Purchase Order';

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
        $exportService = app(ReportExportService::class);
        $orders = $exportService->getSalesData($this->period, $this->fromDate, $this->toDate);
        $paid = $orders->where('payment_status', PaymentStatus::PAID);

        $purchaseOrders = $exportService->getPurchaseOrdersData($this->fromDate, $this->toDate);
        $activePos = $purchaseOrders->where('status', '!=', PurchaseOrderStatus::CANCELLED);
        $poTotal = (float) $activePos->sum('grand_total');
        $poPaid = (float) $activePos->sum('paid_amount');

        return [
            'total_orders' => $orders->count(),
            'paid_orders' => $paid->count(),
            'unpaid_orders' => $orders->where('payment_status', PaymentStatus::UNPAID)->count(),
            'revenue' => (float) $paid->sum('grand_total'),
            'top_products' => Product::query()->orderByDesc('sold_count')->limit(5)->get(),
            'po_count' => $purchaseOrders->count(),
            'po_total' => $poTotal,
            'po_paid' => $poPaid,
            'po_remaining' => max(0.0, $poTotal - $poPaid),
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

    public function downloadPurchaseOrdersExcel(): Response
    {
        return app(ReportExportService::class)->exportPurchaseOrdersExcel($this->fromDate, $this->toDate);
    }

    public function downloadPurchaseOrdersPdf(): Response
    {
        return app(ReportExportService::class)->exportPurchaseOrdersPdf($this->fromDate, $this->toDate);
    }
}
