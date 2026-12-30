<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'variant_name',
        'variant_value',
        'sku',
        'price_adjustment',
        'stock',
        'reserved_stock',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::deleting(function (self $variant): void {
            if ((int) $variant->reserved_stock > 0) {
                throw ValidationException::withMessages([
                    'variants' => ["Varian {$variant->variant_value} memiliki stok tereservasi sehingga tidak dapat dihapus."],
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, (int) $this->stock - (int) $this->reserved_stock);
    }
}
