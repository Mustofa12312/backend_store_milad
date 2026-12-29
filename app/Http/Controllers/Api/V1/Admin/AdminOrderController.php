<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()->with(['payment', 'items']);

        if ($status = $request->query('status')) {
            $query->where('order_status', $status);
        }

        if ($request->filled('is_preorder')) {
            $query->where('is_preorder', $request->boolean('is_preorder'));
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->latest()->paginate(min(50, max(1, (int) $request->integer('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::query()
            ->with(['items', 'payment.logs', 'payment.verifier', 'statusHistories.changer'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    public function updateStatus(Request $request, int $id, OrderService $orderService): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'description' => ['nullable', 'string', 'max:300'],
            'shipping_courier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        $order = Order::query()->findOrFail($id);
        $updated = $orderService->updateStatus(
            $order,
            OrderStatus::from($validated['status']),
            $validated['description'] ?? null,
            $request->user(),
            [
                'shipping_courier' => $validated['shipping_courier'] ?? null,
                'tracking_number' => $validated['tracking_number'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function invoice(int $id, ReportExportService $exportService): Response
    {
        $order = Order::query()->findOrFail($id);

        return $exportService->streamInvoicePdf($order);
    }

    public function label(int $id, ReportExportService $exportService): Response
    {
        $order = Order::query()->findOrFail($id);

        return $exportService->streamShippingLabelPdf($order);
    }
}
