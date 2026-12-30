<?php

namespace App\Models;

use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'po_number',
        'supplier_id',
        'created_by',
        'approved_by',
        'approved_at',
        'order_date',
        'expected_date',
        'received_date',
        'status',
        'payment_scheme',
        'dp_percentage',
        'dp_amount',
        'paid_amount',
        'payment_status',
        'subtotal',
        'discount_total',
        'tax_total',
        'shipping_cost',
        'grand_total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'order_date' => 'date',
            'expected_date' => 'date',
            'received_date' => 'date',
            'status' => PurchaseOrderStatus::class,
            'payment_scheme' => PurchaseOrderPaymentScheme::class,
            'payment_status' => PurchaseOrderPaymentStatus::class,
            'dp_percentage' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    /** Contents are frozen once approved, ordered or paid. */
    public function isEditable(): bool
    {
        return in_array($this->status, [PurchaseOrderStatus::DRAFT, PurchaseOrderStatus::SUBMITTED], true)
            && (float) $this->paid_amount <= 0;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class)->orderByDesc('paid_at');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseOrderReceipt::class)->orderByDesc('received_at');
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0.0, round((float) $this->grand_total - (float) $this->paid_amount, 2));
    }
}
