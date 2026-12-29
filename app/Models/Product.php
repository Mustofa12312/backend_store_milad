<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'discount_price',
        'stock',
        'reserved_stock',
        'min_stock_threshold',
        'weight',
        'sold_count',
        'is_featured',
        'is_preorder',
        'preorder_estimate',
        'preorder_quota',
        'preorder_count',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'min_stock_threshold' => 'integer',
            'weight' => 'integer',
            'sold_count' => 'integer',
            'is_featured' => 'boolean',
            'is_preorder' => 'boolean',
            'preorder_quota' => 'integer',
            'preorder_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class)->latest();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, (int) $this->stock - (int) $this->reserved_stock);
    }

    public function getPreorderRemainingAttribute(): ?int
    {
        if ($this->preorder_quota === null) {
            return null;
        }

        return max(0, (int) $this->preorder_quota - (int) $this->preorder_count);
    }

    public function getCanPreorderAttribute(): bool
    {
        if (! $this->is_preorder || ! $this->is_active) {
            return false;
        }

        if ($this->preorder_quota === null) {
            return true;
        }

        return (int) $this->preorder_count < (int) $this->preorder_quota;
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price) {
            return (float) $this->discount_price;
        }

        return (float) $this->price;
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

        return $image?->image_url;
    }
}
