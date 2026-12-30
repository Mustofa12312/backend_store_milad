<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBundleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'bundle_product_id',
        'item_product_id',
        'item_variant_id',
        'item_name',
        'item_price',
        'quantity',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'item_price' => 'decimal:2',
            'quantity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function bundleProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bundle_product_id');
    }

    public function itemProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'item_product_id');
    }

    public function itemVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'item_variant_id');
    }
}
