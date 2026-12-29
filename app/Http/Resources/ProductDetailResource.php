<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hasDiscount = $this->discount_price !== null
            && (float) $this->discount_price > 0
            && (float) $this->discount_price < (float) $this->price;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => (float) $this->price,
            'discount_price' => $hasDiscount ? (float) $this->discount_price : null,
            'effective_price' => $this->effective_price,
            'available_stock' => $this->available_stock,
            'weight' => $this->weight,
            'sold_count' => $this->sold_count,
            'is_featured' => (bool) $this->is_featured,
            'is_preorder' => (bool) $this->is_preorder,
            'preorder_mode' => $this->preorder_mode ?? 'always',
            'preorder_estimate' => $this->preorder_estimate,
            'preorder_quota' => $this->preorder_quota,
            'preorder_count' => (int) $this->preorder_count,
            'preorder_remaining' => $this->preorder_remaining,
            'can_preorder' => $this->canPreorderFor(),
            'primary_image_url' => $this->primary_image_url,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->image_url,
                'is_primary' => (bool) $img->is_primary,
                'sort_order' => $img->sort_order,
            ])),
            'variants' => $this->whenLoaded('activeVariants', fn () => $this->activeVariants->map(fn ($variant) => [
                'id' => $variant->id,
                'variant_name' => $variant->variant_name,
                'variant_value' => $variant->variant_value,
                'sku' => $variant->sku,
                'price_adjustment' => (float) $variant->price_adjustment,
                'effective_price' => max(0, $this->effective_price + (float) $variant->price_adjustment),
                'available_stock' => $variant->available_stock,
                'can_preorder' => $this->canPreorderFor($variant),
            ])),
        ];
    }
}
