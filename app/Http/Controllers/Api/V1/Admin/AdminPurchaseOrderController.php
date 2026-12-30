<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderPayment;
use App\Services\PurchaseOrderService;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPurchaseOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PurchaseOrder::query()->with(['supplier', 'items']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($paymentStatus = $request->query('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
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

    public function store(Request $request, PurchaseOrderService $poService): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_date' => ['nullable', 'date'],
            'expected_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in([PurchaseOrderStatus::DRAFT->value, PurchaseOrderStatus::SUBMITTED->value])],
            'payment_scheme' => ['required', Rule::enum(PurchaseOrderPaymentScheme::class)],
            'dp_percentage' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'tax_total' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $po = $poService->create($validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Purchase Order berhasil dibuat.',
            'data' => $po,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $po = PurchaseOrder::query()
            ->with(['supplier', 'creator', 'approver', 'items', 'payments.recorder', 'receipts.items.orderItem'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $po,
        ]);
    }

    public function approve(Request $request, int $id, PurchaseOrderService $poService): JsonResponse
    {
        $po = PurchaseOrder::query()->findOrFail($id);
        $updated = $poService->approve($po, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Purchase Order berhasil disetujui.',
            'data' => $updated,
        ]);
    }

    public function markOrdered(int $id, PurchaseOrderService $poService): JsonResponse
    {
        $po = PurchaseOrder::query()->findOrFail($id);
        $updated = $poService->markOrdered($po);

        return response()->json([
            'success' => true,
            'message' => 'Status PO diperbarui menjadi Dipesan ke Supplier.',
            'data' => $updated,
        ]);
    }

    public function recordPayment(Request $request, int $id, PurchaseOrderService $poService): JsonResponse
    {
        $validated = $request->validate([
            'payment_type' => ['required', Rule::enum(PurchaseOrderPaymentType::class)],
            'payment_method' => ['nullable', 'string', 'in:bank_transfer,cash,qris'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'max:5120',
            ],
        ]);

        $po = PurchaseOrder::query()->findOrFail($id);
        $payment = $poService->recordPayment($po, $validated, $request->user(), $request->file('proof'));

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran PO berhasil dicatat.',
            'data' => [
                'payment' => $payment,
                'purchase_order' => $po->fresh(['payments']),
            ],
        ], 201);
    }

    public function receiveGoods(Request $request, int $id, PurchaseOrderService $poService): JsonResponse
    {
        $validated = $request->validate([
            'delivery_note_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.quantity_received' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $po = PurchaseOrder::query()->findOrFail($id);
        $receipt = $poService->receiveGoods(
            $po,
            $validated['items'],
            $request->user(),
            $validated['delivery_note_number'] ?? null,
            $validated['notes'] ?? null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Penerimaan barang berhasil dicatat dan stok produk bertambah.',
            'data' => [
                'receipt' => $receipt,
                'purchase_order' => $po->fresh(['items', 'receipts']),
            ],
        ], 201);
    }

    public function cancel(Request $request, int $id, PurchaseOrderService $poService): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $po = PurchaseOrder::query()->findOrFail($id);
        $updated = $poService->cancel($po, $validated['reason'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Purchase Order dibatalkan.',
            'data' => $updated,
        ]);
    }

    public function pdf(int $id, ReportExportService $exportService): Response
    {
        $po = PurchaseOrder::query()->findOrFail($id);

        return $exportService->streamPurchaseOrderPdf($po);
    }

    public function viewPaymentProof(int $paymentId): StreamedResponse|JsonResponse
    {
        $payment = PurchaseOrderPayment::query()->findOrFail($paymentId);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran PO tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response($payment->proof_path);
    }
}
