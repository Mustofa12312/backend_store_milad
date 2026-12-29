<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderPayment;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function create(array $data, User $admin): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $admin) {
            $scheme = PurchaseOrderPaymentScheme::from($data['payment_scheme'] ?? PurchaseOrderPaymentScheme::DP->value);
            $dpPercentage = $scheme === PurchaseOrderPaymentScheme::DP
                ? (float) ($data['dp_percentage'] ?? 50)
                : 100.0;

            $po = PurchaseOrder::query()->create([
                'po_number' => $this->generateUniqueNumber('PO'),
                'supplier_id' => (int) $data['supplier_id'],
                'created_by' => $admin->id,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_date' => $data['expected_date'] ?? null,
                'status' => PurchaseOrderStatus::from($data['status'] ?? PurchaseOrderStatus::DRAFT->value),
                'payment_scheme' => $scheme,
                'dp_percentage' => $dpPercentage,
                'payment_status' => PurchaseOrderPaymentStatus::UNPAID,
                'discount_total' => (float) ($data['discount_total'] ?? 0),
                'tax_total' => (float) ($data['tax_total'] ?? 0),
                'shipping_cost' => (float) ($data['shipping_cost'] ?? 0),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $rawItem) {
                $product = Product::query()->findOrFail((int) $rawItem['product_id']);
                $variant = ! empty($rawItem['product_variant_id'])
                    ? ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->findOrFail((int) $rawItem['product_variant_id'])
                    : null;

                $qty = (int) $rawItem['quantity_ordered'];
                $unitCost = (float) $rawItem['unit_cost'];

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'variant_label' => $variant ? "{$variant->variant_name}: {$variant->variant_value}" : null,
                    'quantity_ordered' => $qty,
                    'quantity_received' => 0,
                    'unit_cost' => $unitCost,
                    'subtotal' => round($qty * $unitCost, 2),
                ]);
            }

            return $this->recalculateTotals($po);
        });
    }

    public function recalculateTotals(PurchaseOrder $po): PurchaseOrder
    {
        $po->load('items');

        $subtotal = 0.0;
        foreach ($po->items as $item) {
            $lineSubtotal = round((int) $item->quantity_ordered * (float) $item->unit_cost, 2);
            if ((float) $item->subtotal !== $lineSubtotal) {
                $item->update(['subtotal' => $lineSubtotal]);
            }
            $subtotal += $lineSubtotal;
        }

        $grandTotal = max(
            0.0,
            round($subtotal - (float) $po->discount_total + (float) $po->tax_total + (float) $po->shipping_cost, 2)
        );

        $dpAmount = $po->payment_scheme === PurchaseOrderPaymentScheme::DP
            ? round($grandTotal * ((float) $po->dp_percentage / 100), 2)
            : $grandTotal;

        $po->update([
            'subtotal' => $subtotal,
            'grand_total' => $grandTotal,
            'dp_amount' => $dpAmount,
            'payment_status' => $this->resolvePaymentStatus($po, (float) $po->paid_amount, $grandTotal, $dpAmount),
        ]);

        return $po->fresh(['supplier', 'items', 'payments', 'receipts']);
    }

    public function approve(PurchaseOrder $po, User $admin): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $admin) {
            $locked = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PurchaseOrderStatus::DRAFT, PurchaseOrderStatus::SUBMITTED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya PO berstatus Draft atau Diajukan yang dapat disetujui.'],
                ]);
            }

            $locked->update([
                'status' => PurchaseOrderStatus::APPROVED,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            return $locked->fresh(['supplier', 'items']);
        });
    }

    public function markOrdered(PurchaseOrder $po): PurchaseOrder
    {
        return DB::transaction(function () use ($po) {
            $locked = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PurchaseOrderStatus::DRAFT, PurchaseOrderStatus::SUBMITTED, PurchaseOrderStatus::APPROVED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['PO ini tidak dapat ditandai sebagai dipesan ke supplier.'],
                ]);
            }

            $locked->update([
                'status' => PurchaseOrderStatus::ORDERED,
            ]);

            return $locked->fresh(['supplier', 'items']);
        });
    }

    public function recordPayment(
        PurchaseOrder $po,
        array $data,
        User $admin,
        ?UploadedFile $proof = null
    ): PurchaseOrderPayment {
        $proofPath = null;
        if ($proof) {
            $ext = strtolower($proof->getClientOriginalExtension() ?: $proof->guessExtension() ?: 'jpg');
            $proofPath = $proof->storeAs(
                "po-payment-proofs/{$po->po_number}",
                Str::uuid()->toString().'.'.$ext,
                'local'
            );
        } elseif (! empty($data['proof_path'])) {
            $proofPath = $data['proof_path'];
        }

        return DB::transaction(function () use ($po, $data, $admin, $proofPath) {
            $locked = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PurchaseOrderStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['PO yang sudah dibatalkan tidak dapat menerima pencatatan pembayaran.'],
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $remaining = $locked->remaining_balance;

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Nominal pembayaran harus lebih besar dari 0.'],
                ]);
            }

            if ($amount > $remaining + 0.01) {
                $formattedRemaining = number_format($remaining, 0, ',', '.');
                throw ValidationException::withMessages([
                    'amount' => ["Nominal pembayaran melebihi sisa tagihan PO (Rp {$formattedRemaining})."],
                ]);
            }

            $paymentType = PurchaseOrderPaymentType::from($data['payment_type']);

            $payment = PurchaseOrderPayment::query()->create([
                'purchase_order_id' => $locked->id,
                'payment_type' => $paymentType,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'amount' => $amount,
                'paid_at' => $data['paid_at'] ?? now(),
                'reference_number' => $data['reference_number'] ?? null,
                'proof_path' => $proofPath,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $admin->id,
            ]);

            $newPaidAmount = round((float) $locked->paid_amount + $amount, 2);
            $newPaymentStatus = $this->resolvePaymentStatus(
                $locked,
                $newPaidAmount,
                (float) $locked->grand_total,
                (float) $locked->dp_amount
            );

            $locked->update([
                'paid_amount' => $newPaidAmount,
                'payment_status' => $newPaymentStatus,
            ]);

            return $payment;
        });
    }

    /**
     * Receive goods (partial or full) from supplier and increment physical stock.
     *
     * @param  array<int, array{purchase_order_item_id: int, quantity_received: int, notes?: ?string}>  $itemsQuantities
     */
    public function receiveGoods(
        PurchaseOrder $po,
        array $itemsQuantities,
        User $admin,
        ?string $deliveryNoteNumber = null,
        ?string $notes = null
    ): PurchaseOrderReceipt {
        return DB::transaction(function () use ($po, $itemsQuantities, $admin, $deliveryNoteNumber, $notes) {
            $lockedPo = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedPo->status, [
                PurchaseOrderStatus::APPROVED,
                PurchaseOrderStatus::ORDERED,
                PurchaseOrderStatus::PARTIAL_RECEIVED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => ['PO harus berstatus Disetujui, Dipesan, atau Diterima Sebagian untuk mencatat penerimaan barang.'],
                ]);
            }

            $validEntries = collect($itemsQuantities)
                ->filter(fn ($entry) => (int) ($entry['quantity_received'] ?? 0) > 0)
                ->values();

            if ($validEntries->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['Minimal satu item harus memiliki jumlah diterima lebih dari 0.'],
                ]);
            }

            $receipt = PurchaseOrderReceipt::query()->create([
                'receipt_number' => $this->generateUniqueNumber('GRN'),
                'purchase_order_id' => $lockedPo->id,
                'received_by' => $admin->id,
                'received_at' => now(),
                'delivery_note_number' => $deliveryNoteNumber,
                'notes' => $notes,
            ]);

            foreach ($validEntries as $entry) {
                $poItem = PurchaseOrderItem::query()
                    ->where('purchase_order_id', $lockedPo->id)
                    ->whereKey((int) $entry['purchase_order_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $qty = (int) $entry['quantity_received'];
                $remaining = $poItem->remaining_quantity;

                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => ["Jumlah diterima untuk {$poItem->product_name} ({$qty}) melebihi sisa pesanan ({$remaining})."],
                    ]);
                }

                PurchaseOrderReceiptItem::query()->create([
                    'purchase_order_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => $qty,
                    'notes' => $entry['notes'] ?? null,
                ]);

                $poItem->increment('quantity_received', $qty);

                $product = Product::query()->whereKey($poItem->product_id)->lockForUpdate()->firstOrFail();

                if ($poItem->product_variant_id) {
                    $variant = ProductVariant::query()->whereKey($poItem->product_variant_id)->lockForUpdate()->first();
                    if ($variant) {
                        $before = (int) $variant->stock;
                        $variant->increment('stock', $qty);
                        $product->increment('stock', $qty);

                        InventoryTransaction::query()->create([
                            'product_id' => $product->id,
                            'product_variant_id' => $variant->id,
                            'purchase_order_id' => $lockedPo->id,
                            'type' => InventoryTransactionType::IN,
                            'quantity' => $qty,
                            'stock_before' => $before,
                            'stock_after' => $before + $qty,
                            'note' => "Penerimaan PO {$lockedPo->po_number} ({$receipt->receipt_number}) - {$variant->variant_value}",
                            'created_by' => $admin->id,
                        ]);

                        continue;
                    }
                }

                $before = (int) $product->stock;
                $product->increment('stock', $qty);

                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'purchase_order_id' => $lockedPo->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $before + $qty,
                    'note' => "Penerimaan PO {$lockedPo->po_number} ({$receipt->receipt_number})",
                    'created_by' => $admin->id,
                ]);
            }

            $allItems = PurchaseOrderItem::query()->where('purchase_order_id', $lockedPo->id)->get();
            $allReceived = $allItems->every(fn (PurchaseOrderItem $item) => $item->quantity_received >= $item->quantity_ordered);

            $lockedPo->update([
                'status' => $allReceived ? PurchaseOrderStatus::RECEIVED : PurchaseOrderStatus::PARTIAL_RECEIVED,
                'received_date' => $allReceived ? now()->toDateString() : $lockedPo->received_date,
            ]);

            return $receipt->load('items.orderItem');
        });
    }

    public function cancel(PurchaseOrder $po, ?string $reason = null): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $reason) {
            $locked = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [PurchaseOrderStatus::PARTIAL_RECEIVED, PurchaseOrderStatus::RECEIVED, PurchaseOrderStatus::CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['PO yang sudah menerima barang atau sudah dibatalkan tidak dapat dibatalkan.'],
                ]);
            }

            $notes = $locked->notes;
            if ($reason) {
                $notes = trim(($notes ? $notes."\n" : '')."Alasan pembatalan: {$reason}");
            }

            $locked->update([
                'status' => PurchaseOrderStatus::CANCELLED,
                'notes' => $notes,
            ]);

            return $locked->fresh();
        });
    }

    private function resolvePaymentStatus(
        PurchaseOrder $po,
        float $paidAmount,
        float $grandTotal,
        float $dpAmount
    ): PurchaseOrderPaymentStatus {
        if ($paidAmount <= 0) {
            return PurchaseOrderPaymentStatus::UNPAID;
        }

        if ($grandTotal > 0 && $paidAmount >= ($grandTotal - 0.01)) {
            return PurchaseOrderPaymentStatus::PAID;
        }

        if ($po->payment_scheme === PurchaseOrderPaymentScheme::DP && $paidAmount >= ($dpAmount - 0.01)) {
            return PurchaseOrderPaymentStatus::DP_PAID;
        }

        return PurchaseOrderPaymentStatus::DP_PAID;
    }

    private function generateUniqueNumber(string $prefix): string
    {
        $datePrefix = now()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('ymd');

        do {
            $code = "{$prefix}-{$datePrefix}-".strtoupper(Str::random(5));
        } while (
            $prefix === 'PO'
                ? PurchaseOrder::query()->where('po_number', $code)->exists()
                : PurchaseOrderReceipt::query()->where('receipt_number', $code)->exists()
        );

        return $code;
    }
}
