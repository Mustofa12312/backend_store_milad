<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadPaymentProofRequest;
use App\Http\Resources\OrderTrackingResource;
use App\Models\Order;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\ReportExportService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderTrackingController extends Controller
{
    public function show(Request $request, string $orderNumber): JsonResponse
    {
        if (! filter_var(Setting::getValue('order_tracking_enabled', '1'), FILTER_VALIDATE_BOOLEAN)) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur Lacak Pesanan sedang dinonaktifkan sementara oleh pengelola toko.',
            ], 403);
        }

        $phone = (string) $request->query('phone', '');
        if ($phone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp wajib disertakan untuk melacak pesanan.',
            ], 422);
        }

        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->with(['items', 'payment', 'statusHistories'])
            ->first();

        if (! $order || ! PhoneNormalizer::matches($order->customer_phone, $phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan atau nomor WhatsApp tidak sesuai.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderTrackingResource($order),
        ]);
    }

    public function uploadProof(
        UploadPaymentProofRequest $request,
        string $orderNumber,
        PaymentService $paymentService
    ): JsonResponse {
        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->firstOrFail();

        $validated = $request->validated();
        $payment = $paymentService->uploadProof(
            $order,
            $validated['phone'],
            $request->file('proof'),
            $validated['payment_method'] ?? null,
            $validated['notes'] ?? null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi panitia.',
            'data' => [
                'order_number' => $order->order_number,
                'payment_status' => $payment->status->value,
                'order_status' => $order->fresh()->order_status->value,
            ],
        ]);
    }

    public function invoice(Request $request, string $orderNumber, ReportExportService $exportService): Response
    {
        $phone = (string) $request->query('phone', '');
        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->with(['items', 'payment'])
            ->first();

        if (! $order || $phone === '' || ! PhoneNormalizer::matches($order->customer_phone, $phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki otorisasi untuk mengunduh invoice pesanan ini.',
            ], 403);
        }

        return $exportService->streamInvoicePdf($order);
    }
}
