<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
    ) {}

    public function uploadProof(
        Order $order,
        string $phone,
        UploadedFile $file,
        ?string $paymentMethod = null,
        ?string $notes = null
    ): Payment {
        if (! PhoneNormalizer::matches($order->customer_phone, $phone)) {
            throw ValidationException::withMessages([
                'phone' => ['Nomor WhatsApp tidak sesuai dengan data pesanan ini.'],
            ]);
        }

        $this->assertAcceptsProof($order);

        $extension = strtolower($file->guessExtension() ?: 'jpg');
        $randomFilename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs("payment-proofs/{$order->order_number}", $randomFilename, 'local');

        try {
            return $this->storeProof($order, $storedPath, $file, $paymentMethod, $notes);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);

            throw $e;
        }
    }

    private function storeProof(
        Order $order,
        string $storedPath,
        UploadedFile $file,
        ?string $paymentMethod,
        ?string $notes
    ): Payment {
        return DB::transaction(function () use ($order, $storedPath, $file, $paymentMethod, $notes) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertAcceptsProof($lockedOrder);
            $payment = Payment::query()->where('order_id', $lockedOrder->id)->lockForUpdate()->first();

            if (! $payment) {
                $payment = Payment::query()->create([
                    'order_id' => $lockedOrder->id,
                    'payment_method' => $paymentMethod ? PaymentMethod::from($paymentMethod) : PaymentMethod::BANK_TRANSFER,
                    'amount' => $lockedOrder->grand_total,
                    'status' => PaymentStatus::UNPAID,
                ]);
            }

            if ($payment->status === PaymentStatus::PAID) {
                throw ValidationException::withMessages([
                    'order' => ['Pembayaran sudah berstatus lunas.'],
                ]);
            }

            $payment->update([
                'payment_method' => $paymentMethod ? PaymentMethod::from($paymentMethod) : $payment->payment_method,
                'proof_path' => $storedPath,
                'proof_original_name' => $file->getClientOriginalName(),
                'status' => PaymentStatus::WAITING_VERIFICATION,
                'rejection_reason' => null,
                'notes' => $notes,
            ]);

            $lockedOrder->update([
                'payment_status' => PaymentStatus::WAITING_VERIFICATION,
                'order_status' => OrderStatus::WAITING_VERIFICATION,
            ]);

            PaymentLog::query()->create([
                'payment_id' => $payment->id,
                'action' => 'PROOF_UPLOADED',
                'status' => PaymentStatus::WAITING_VERIFICATION->value,
                'note' => $notes ?: 'Pembeli mengunggah bukti pembayaran.',
                'proof_path' => $storedPath,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => OrderStatus::WAITING_VERIFICATION,
                'description' => 'Bukti pembayaran diunggah. Menunggu verifikasi panitia.',
            ]);

            return $payment->fresh('logs');
        });
    }

    private function assertAcceptsProof(Order $order): void
    {
        if (in_array($order->order_status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED, OrderStatus::COMPLETED], true)) {
            throw ValidationException::withMessages([
                'order' => ['Pesanan ini sudah tidak dapat menerima unggahan bukti pembayaran.'],
            ]);
        }

        if ($order->payment_status === PaymentStatus::PAID) {
            throw ValidationException::withMessages([
                'order' => ['Pembayaran untuk pesanan ini sudah diverifikasi dan lunas.'],
            ]);
        }

        if (
            $order->order_status === OrderStatus::PENDING_PAYMENT
            && in_array($order->payment_status, [PaymentStatus::UNPAID, PaymentStatus::REJECTED], true)
            && $order->expires_at
            && $order->expires_at->isPast()
        ) {
            throw ValidationException::withMessages([
                'order' => ['Batas waktu pembayaran untuk pesanan ini telah berakhir. Silakan buat pesanan baru.'],
            ]);
        }
    }

    public function verify(Payment $payment, User $admin, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $notes) {
            // Same lock order as uploads and status changes (order, then payment) to avoid deadlocks.
            $lockedOrder = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::PAID) {
                throw ValidationException::withMessages([
                    'payment' => ['Pembayaran ini sudah diverifikasi sebelumnya.'],
                ]);
            }

            if (in_array($lockedOrder->order_status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true)) {
                throw ValidationException::withMessages([
                    'payment' => ['Pesanan telah dibatalkan atau kedaluwarsa sehingga tidak dapat diverifikasi.'],
                ]);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::PAID,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => null,
                'notes' => $notes ?? $lockedPayment->notes,
            ]);

            $lockedOrder->update([
                'payment_status' => PaymentStatus::PAID,
                'order_status' => OrderStatus::PROCESSING,
            ]);

            $this->inventoryService->deductReservedForOrder($lockedOrder, $admin);

            PaymentLog::query()->create([
                'payment_id' => $lockedPayment->id,
                'action' => 'VERIFIED',
                'status' => PaymentStatus::PAID->value,
                'note' => $notes ?: 'Pembayaran disetujui oleh panitia.',
                'proof_path' => $lockedPayment->proof_path,
                'acted_by' => $admin->id,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => OrderStatus::PROCESSING,
                'description' => 'Pembayaran telah diverifikasi. Pesanan sedang disiapkan.',
                'changed_by' => $admin->id,
            ]);

            return $lockedPayment->fresh(['order', 'verifier', 'logs']);
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            // Same lock order as uploads and status changes (order, then payment) to avoid deadlocks.
            $lockedOrder = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::PAID) {
                throw ValidationException::withMessages([
                    'payment' => ['Pembayaran yang sudah lunas tidak dapat ditolak.'],
                ]);
            }

            if (in_array($lockedOrder->order_status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true)) {
                throw ValidationException::withMessages([
                    'payment' => ['Pesanan telah dibatalkan atau kedaluwarsa sehingga pembayarannya tidak dapat ditolak.'],
                ]);
            }

            // Give the buyer a full payment window to upload a new proof.
            $newDeadline = now()->addHours(max(1, (int) Setting::getValue('payment_expiry_hours', 24)));

            $lockedPayment->update([
                'status' => PaymentStatus::REJECTED,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $lockedOrder->update([
                'payment_status' => PaymentStatus::REJECTED,
                'order_status' => OrderStatus::PENDING_PAYMENT,
                'expires_at' => $lockedOrder->expires_at?->greaterThan($newDeadline)
                    ? $lockedOrder->expires_at
                    : $newDeadline,
            ]);

            PaymentLog::query()->create([
                'payment_id' => $lockedPayment->id,
                'action' => 'REJECTED',
                'status' => PaymentStatus::REJECTED->value,
                'note' => $reason,
                'proof_path' => $lockedPayment->proof_path,
                'acted_by' => $admin->id,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'description' => "Bukti pembayaran ditolak: {$reason}. Silakan unggah ulang bukti pembayaran yang valid.",
                'changed_by' => $admin->id,
            ]);

            return $lockedPayment->fresh(['order', 'verifier', 'logs']);
        });
    }
}
