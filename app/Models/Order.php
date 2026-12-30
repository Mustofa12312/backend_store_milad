<?php

namespace App\Models;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'coupon_id',
        'coupon_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'fulfillment_method',
        'shipping_address',
        'subtotal',
        'discount_total',
        'shipping_cost',
        'grand_total',
        'order_status',
        'payment_status',
        'is_preorder',
        'preorder_estimate',
        'notes',
        'tracking_number',
        'shipping_courier',
        'idempotency_key',
        'stock_deducted',
        'stock_released',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'fulfillment_method' => FulfillmentMethod::class,
            'order_status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'stock_deducted' => 'boolean',
            'stock_released' => 'boolean',
            'is_preorder' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    /** Paid orders that were not cancelled afterwards. */
    public function scopeRevenue(Builder $query): Builder
    {
        return $query
            ->where('payment_status', PaymentStatus::PAID)
            ->whereNotIn('order_status', [OrderStatus::CANCELLED, OrderStatus::EXPIRED]);
    }

    public function countsAsRevenue(): bool
    {
        return $this->payment_status === PaymentStatus::PAID
            && ! in_array($this->order_status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }
}
