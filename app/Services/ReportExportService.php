<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportExportService
{
    public function streamInvoicePdf(Order $order): Response
    {
        $order->loadMissing(['items', 'payment']);
        $storeName = Setting::getValue('store_name', 'Panyeppen Heritage Store');
        $storeAddress = Setting::getValue('store_address', 'PP. Panyeppen, Pamekasan, Madura');
        $storeWhatsapp = Setting::getValue('store_whatsapp', '6281234567890');
        $tz = config('app.display_timezone', 'Asia/Jakarta');

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'storeName' => $storeName,
            'storeAddress' => $storeAddress,
            'storeWhatsapp' => $storeWhatsapp,
            'tz' => $tz,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Invoice-{$order->order_number}.pdf");
    }

    public function streamShippingLabelPdf(Order $order): Response
    {
        $order->loadMissing(['items']);
        $storeName = Setting::getValue('store_name', 'Panyeppen Heritage Store');
        $storeAddress = Setting::getValue('store_address', 'PP. Panyeppen, Pamekasan, Madura');
        $storeWhatsapp = Setting::getValue('store_whatsapp', '6281234567890');

        $pdf = Pdf::loadView('pdf.shipping-label', [
            'order' => $order,
            'storeName' => $storeName,
            'storeAddress' => $storeAddress,
            'storeWhatsapp' => $storeWhatsapp,
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("Label-{$order->order_number}.pdf");
    }

    public function streamPurchaseOrderPdf(PurchaseOrder $po): Response
    {
        $po->loadMissing(['supplier', 'items', 'creator', 'approver']);
        $storeName = Setting::getValue('store_name', 'Panyeppen Heritage Store');
        $storeAddress = Setting::getValue('store_address', 'PP. Panyeppen, Pamekasan, Madura');

        $pdf = Pdf::loadView('pdf.purchase-order', [
            'po' => $po,
            'storeName' => $storeName,
            'storeAddress' => $storeAddress,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("PO-{$po->po_number}.pdf");
    }

    public function getSalesData(string $period = 'monthly', ?string $from = null, ?string $to = null): Collection
    {
        $query = Order::query()->with(['items', 'payment']);

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        if (! $from && ! $to) {
            $query->where('created_at', '>=', match ($period) {
                'daily' => now()->startOfDay(),
                'weekly' => now()->subDays(7)->startOfDay(),
                default => now()->startOfMonth(),
            });
        }

        return $query->latest()->get();
    }

    public function exportSalesPdf(string $period = 'monthly', ?string $from = null, ?string $to = null): Response
    {
        $orders = $this->getSalesData($period, $from, $to);
        $paidOrders = $orders->where('payment_status', PaymentStatus::PAID);

        $pdf = Pdf::loadView('pdf.sales-report', [
            'orders' => $orders,
            'totalRevenue' => (float) $paidOrders->sum('grand_total'),
            'paidCount' => $paidOrders->count(),
            'unpaidCount' => $orders->where('payment_status', PaymentStatus::UNPAID)->count(),
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'tz' => config('app.display_timezone', 'Asia/Jakarta'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penjualan-panyeppen-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportSalesExcel(string $period = 'monthly', ?string $from = null, ?string $to = null): BinaryFileResponse
    {
        $orders = $this->getSalesData($period, $from, $to);
        $tz = config('app.display_timezone', 'Asia/Jakarta');

        $tempFile = tempnam(sys_get_temp_dir(), 'sales_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempFile);

        $writer->addRow(Row::fromValues([
            'No. Pesanan',
            'Tanggal (WIB)',
            'Pembeli',
            'No. WhatsApp',
            'Pengambilan',
            'Subtotal',
            'Diskon',
            'Ongkos Kirim',
            'Grand Total',
            'Status Pembayaran',
            'Status Pesanan',
        ]));

        foreach ($orders as $order) {
            $writer->addRow(Row::fromValues([
                $order->order_number,
                $order->created_at?->timezone($tz)->format('Y-m-d H:i') ?? '-',
                $order->customer_name,
                $order->customer_phone,
                $order->fulfillment_method?->label() ?? '-',
                (float) $order->subtotal,
                (float) $order->discount_total,
                (float) $order->shipping_cost,
                (float) $order->grand_total,
                $order->payment_status?->label() ?? '-',
                $order->order_status?->label() ?? '-',
            ]));
        }

        $writer->close();

        return response()->download($tempFile, 'laporan-penjualan-panyeppen-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }

    public function exportInventoryPdf(): Response
    {
        $products = Product::query()->with(['category', 'variants'])->orderBy('name')->get();

        $pdf = Pdf::loadView('pdf.inventory-report', [
            'products' => $products,
            'generatedAt' => now()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y H:i').' WIB',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-stok-panyeppen-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportInventoryExcel(): BinaryFileResponse
    {
        $products = Product::query()->with('category')->orderBy('name')->get();

        $tempFile = tempnam(sys_get_temp_dir(), 'inventory_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempFile);

        $writer->addRow(Row::fromValues([
            'SKU',
            'Nama Produk',
            'Kategori',
            'Harga Normal',
            'Harga Diskon',
            'Stok Fisik',
            'Stok Tereservasi',
            'Stok Tersedia',
            'Terjual',
            'Batas Minimum',
            'Status',
        ]));

        foreach ($products as $product) {
            $writer->addRow(Row::fromValues([
                $product->sku,
                $product->name,
                $product->category?->name ?? '-',
                (float) $product->price,
                $product->discount_price ? (float) $product->discount_price : '-',
                (int) $product->stock,
                (int) $product->reserved_stock,
                $product->available_stock,
                (int) $product->sold_count,
                (int) $product->min_stock_threshold,
                $product->is_active ? 'Aktif' : 'Nonaktif',
            ]));
        }

        $writer->close();

        return response()->download($tempFile, 'laporan-stok-panyeppen-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }
}
