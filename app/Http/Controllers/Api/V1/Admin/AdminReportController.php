<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminReportController extends Controller
{
    public function sales(Request $request, ReportExportService $exportService): Response|JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $period = (string) $request->query('period', 'monthly');
        $from = $request->query('from');
        $to = $request->query('to');
        $format = $request->query('format', 'json');

        if ($format === 'pdf') {
            return $exportService->exportSalesPdf($period, $from, $to);
        }

        if ($format === 'xlsx') {
            return $exportService->exportSalesExcel($period, $from, $to);
        }

        $orders = $exportService->getSalesData($period, $from, $to);
        $paidOrders = $orders->filter->countsAsRevenue();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => $period,
                'total_orders' => $orders->count(),
                'paid_orders' => $paidOrders->count(),
                'unpaid_orders' => $orders->where('payment_status', PaymentStatus::UNPAID)->count(),
                'total_revenue' => (float) $paidOrders->sum('grand_total'),
                'orders' => $orders,
            ],
        ]);
    }

    public function inventory(Request $request, ReportExportService $exportService): Response|JsonResponse
    {
        $format = $request->query('format', 'json');

        if ($format === 'pdf') {
            return $exportService->exportInventoryPdf();
        }

        if ($format === 'xlsx') {
            return $exportService->exportInventoryExcel();
        }

        $products = Product::query()->with('category')->orderBy('name')->get()->map(fn (Product $p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'category' => $p->category?->name,
            'stock' => $p->stock,
            'reserved_stock' => $p->reserved_stock,
            'available_stock' => $p->available_stock,
            'min_stock_threshold' => $p->min_stock_threshold,
            'sold_count' => $p->sold_count,
            'is_low_stock' => $p->is_active
                && (! $p->is_preorder || ($p->preorder_mode ?? 'always') === 'when_out_of_stock')
                && $p->available_stock <= $p->min_stock_threshold,
        ]);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function purchaseOrders(Request $request, ReportExportService $exportService): Response|JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $request->query('from');
        $to = $request->query('to');
        $format = $request->query('format', 'json');

        if ($format === 'pdf') {
            return $exportService->exportPurchaseOrdersPdf($from, $to);
        }

        if ($format === 'xlsx') {
            return $exportService->exportPurchaseOrdersExcel($from, $to);
        }

        $purchaseOrders = $exportService->getPurchaseOrdersData($from, $to);
        $activePos = $purchaseOrders->where('status', '!=', PurchaseOrderStatus::CANCELLED);
        $totalValue = (float) $activePos->sum('grand_total');
        $totalPaid = (float) $activePos->sum('paid_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_po' => $purchaseOrders->count(),
                'total_value' => $totalValue,
                'total_paid' => $totalPaid,
                'total_remaining' => max(0.0, $totalValue - $totalPaid),
                'purchase_orders' => $purchaseOrders,
            ],
        ]);
    }
}
