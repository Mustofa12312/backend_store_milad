<?php

namespace App\Models;

use App\Enums\PurchaseOrderPaymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'payment_type',
        'payment_method',
        'amount',
        'paid_at',
        'reference_number',
        'proof_path',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_type' => PurchaseOrderPaymentType::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
