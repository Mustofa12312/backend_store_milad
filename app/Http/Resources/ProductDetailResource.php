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
            'is_bundle' => (bool) $this->is_bundle,
            'bundle_label' => $this->bundle_label,
            'bundle_items_total_value' => $this->is_bundle ? $this->bundle_items_total_value : 0.0,
            'bundle_items' => $this->whenLoaded('bundleItems', fn () => $this->bundleItems->map(fn ($item) => [
                'id' => $item->id,
                'item_product_id' => $item->item_product_id,
                'item_product_slug' => $item->itemProduct?->is_active ? $item->itemProduct->slug : null,
                'item_variant_id' => $item->item_variant_id,
                'item_name' => $item->item_name,
                'item_price' => $item->item_price !== null ? (float) $item->item_price : null,
                'quantity' => (int) $item->quantity,
                'notes' => $item->notes,
                'image_url' => $item->itemProduct?->primary_image_url,
            ])->values()),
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
