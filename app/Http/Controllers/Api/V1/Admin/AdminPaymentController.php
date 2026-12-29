<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()->with(['order', 'verifier']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->whereHas('order', function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        $payments = $query->latest('updated_at')->paginate(min(50, max(1, (int) $request->integer('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $payments->items(),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function verify(Request $request, int $id, PaymentService $paymentService): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $payment = Payment::query()->findOrFail($id);
        $verified = $paymentService->verify($payment, $request->user(), $validated['notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil diverifikasi.',
            'data' => $verified,
        ]);
    }

    public function reject(Request $request, int $id, PaymentService $paymentService): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $payment = Payment::query()->findOrFail($id);
        $rejected = $paymentService->reject($payment, $request->user(), $validated['reason']);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran ditolak dan pembeli dapat mengunggah ulang bukti.',
            'data' => $rejected,
        ]);
    }

    public function viewProof(int $id): StreamedResponse|JsonResponse
    {
        $payment = Payment::query()->findOrFail($id);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response($payment->proof_path);
    }
}
