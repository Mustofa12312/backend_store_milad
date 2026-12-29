<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hasDiscount = $this->discount_price !== null
            && (float) $this->discount_price > 0
            && (float) $this->discount_price < (float) $this->price;

        $discountPercentage = $hasDiscount
            ? (int) round((((float) $this->price - (float) $this->discount_price) / (float) $this->price) * 100)
            : 0;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'price' => (float) $this->price,
            'discount_price' => $hasDiscount ? (float) $this->discount_price : null,
            'effective_price' => $this->effective_price,
            'discount_percentage' => $discountPercentage,
            'available_stock' => $this->available_stock,
            'sold_count' => $this->sold_count,
            'is_featured' => (bool) $this->is_featured,
            'is_preorder' => (bool) $this->is_preorder,
            'preorder_mode' => $this->preorder_mode ?? 'always',
            'preorder_estimate' => $this->preorder_estimate,
            'preorder_quota' => $this->preorder_quota,
            'preorder_count' => (int) $this->preorder_count,
            'preorder_remaining' => $this->preorder_remaining,
            'can_preorder' => $this->canPreorderFor(),
            'has_variants' => $this->whenLoaded('activeVariants', fn () => $this->activeVariants->isNotEmpty(), false),
            'primary_image_url' => $this->primary_image_url,
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
