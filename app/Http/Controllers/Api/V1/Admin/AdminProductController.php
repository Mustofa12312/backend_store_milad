<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\InventoryTransactionType;
use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductBundleItem;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use App\Support\HeritageAssetGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()->with(['category', 'variants', 'images', 'bundleItems.itemProduct']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->filled('is_bundle')) {
            $query->where('is_bundle', $request->boolean('is_bundle'));
        }

        if ($request->boolean('low_stock')) {
            $query->where('is_active', true)
                ->where(function ($q) {
                    $q->where('is_preorder', false)
                        ->orWhere('preorder_mode', 'when_out_of_stock');
                })
                ->whereRaw('(stock - reserved_stock) <= min_stock_threshold');
        }

        $products = $query->latest()->paginate(min(100, max(1, (int) $request->integer('per_page', 30))));

        return response()->json([
            'success' => true,
            'data' => collect($products->items())->map(fn (Product $p) => $this->formatAdminProduct($p)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:products,slug'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'weight' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_bundle' => ['boolean'],
            'bundle_label' => ['nullable', 'string', 'max:60'],
            'bundle_items' => ['nullable', 'array'],
            'bundle_items.*.item_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'bundle_items.*.item_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'bundle_items.*.item_name' => ['required_with:bundle_items', 'string', 'max:180'],
            'bundle_items.*.item_price' => ['nullable', 'numeric', 'min:0'],
            'bundle_items.*.quantity' => ['required_with:bundle_items', 'integer', 'min:1'],
            'bundle_items.*.notes' => ['nullable', 'string', 'max:180'],
            'is_preorder' => ['boolean'],
            'preorder_mode' => ['nullable', Rule::in(['always', 'when_out_of_stock'])],
            'preorder_estimate' => ['nullable', 'string', 'max:150'],
            'preorder_quota' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $bundleItemsInput = $validated['bundle_items'] ?? [];
        unset($validated['bundle_items']);

        $product = DB::transaction(function () use ($validated, $bundleItemsInput, $request) {
            $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
            if (Product::query()->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }
            $validated['slug'] = $slug;

            $product = Product::query()->create($validated);

            if ($product->is_bundle && ! empty($bundleItemsInput)) {
                $this->syncBundleItems($product, $bundleItemsInput);
            }

            if ((int) $product->stock > 0) {
                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => (int) $product->stock,
                    'stock_before' => 0,
                    'stock_after' => (int) $product->stock,
                    'note' => 'Stok awal saat penambahan produk',
                    'created_by' => $request->user()?->id,
                ]);
            }

            $imgPath = HeritageAssetGenerator::generateProductImage(
                $product->slug,
                $product->name,
                $product->is_bundle
                    ? ($product->bundle_label ?: 'Paket Bundling')
                    : ($product->category?->name ?? 'Milad 2 Abad'),
                1
            );

            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_path' => $imgPath,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            return $product->load(['category', 'images', 'variants', 'bundleItems.itemProduct']);
        });

        Cache::forget('public_categories_v2');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $this->formatAdminProduct($product),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::query()->findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'max:180'],
            'sku' => ['sometimes', 'string', 'max:100', "unique:products,sku,{$product->id}"],
            'description' => ['sometimes', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'min_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'weight' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_bundle' => ['boolean'],
            'bundle_label' => ['nullable', 'string', 'max:60'],
            'bundle_items' => ['nullable', 'array'],
            'bundle_items.*.item_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'bundle_items.*.item_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'bundle_items.*.item_name' => ['required_with:bundle_items', 'string', 'max:180'],
            'bundle_items.*.item_price' => ['nullable', 'numeric', 'min:0'],
            'bundle_items.*.quantity' => ['required_with:bundle_items', 'integer', 'min:1'],
            'bundle_items.*.notes' => ['nullable', 'string', 'max:180'],
            'is_preorder' => ['boolean'],
            'preorder_mode' => ['nullable', Rule::in(['always', 'when_out_of_stock'])],
            'preorder_estimate' => ['nullable', 'string', 'max:150'],
            'preorder_quota' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $targetPrice = (float) ($validated['price'] ?? $product->price);
        if (array_key_exists('discount_price', $validated) && $validated['discount_price'] !== null && (float) $validated['discount_price'] >= $targetPrice) {
            throw ValidationException::withMessages([
                'discount_price' => ['Harga diskon harus lebih kecil dari harga normal.'],
            ]);
        }

        $hasBundleItems = array_key_exists('bundle_items', $validated);
        $bundleItemsInput = $validated['bundle_items'] ?? [];
        unset($validated['bundle_items']);

        DB::transaction(function () use ($product, $validated, $hasBundleItems, $bundleItemsInput) {
            $product->update($validated);

            if (! $product->is_bundle) {
                $product->bundleItems()->delete();
            } elseif ($hasBundleItems) {
                $this->syncBundleItems($product, $bundleItemsInput);
            }
        });

        Cache::forget('public_categories_v2');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants', 'bundleItems.itemProduct'])),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::query()->with('images')->findOrFail($id);

        if (! $product->isDeletable()) {
            return response()->json([
                'success' => false,
                'message' => 'Produk yang memiliki riwayat pesanan, Purchase Order, atau stok tereservasi tidak dapat dihapus. Nonaktifkan produk saja.',
            ], 422);
        }

        DB::transaction(function () use ($product) {
            foreach ($product->images as $img) {
                $this->deleteUnusedStorageFile($img->image_path, $img->id);
            }
            $product->delete();
        });

        Cache::forget('public_categories_v2');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
        ]);
    }

    public function uploadImage(Request $request, int $id): JsonResponse
    {
        $product = Product::query()->with('images')->findOrFail($id);

        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('image')->store("products/{$product->slug}", 'public');
        $makePrimary = (bool) ($validated['is_primary'] ?? ($product->images->isEmpty()));

        DB::transaction(function () use ($product, $path, $makePrimary) {
            if ($makePrimary) {
                $product->images()->update(['is_primary' => false]);
            }

            $nextSort = ((int) $product->images()->max('sort_order')) + 1;

            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_path' => $path,
                'is_primary' => $makePrimary,
                'sort_order' => $nextSort,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Foto produk berhasil diunggah.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ], 201);
    }

    public function setPrimaryImage(int $id, int $imageId): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $image = ProductImage::query()->where('product_id', $product->id)->findOrFail($imageId);

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Foto utama berhasil diperbarui.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ]);
    }

    public function deleteImage(int $id, int $imageId): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $image = ProductImage::query()->where('product_id', $product->id)->findOrFail($imageId);

        DB::transaction(function () use ($product, $image) {
            $wasPrimary = $image->is_primary;
            $path = $image->image_path;
            $deletedId = $image->id;
            $image->delete();

            $this->deleteUnusedStorageFile($path, $deletedId);

            if ($wasPrimary) {
                $next = $product->images()->orderBy('sort_order')->first();
                if ($next) {
                    $next->update(['is_primary' => true]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Foto produk berhasil dihapus.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ]);
    }

    public function storeVariant(Request $request, int $id, InventoryService $inventoryService): JsonResponse
    {
        $product = Product::query()->findOrFail($id);

        $validated = $request->validate([
            'variant_name' => ['required', 'string', 'max:80'],
            'variant_value' => ['required', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:100', 'unique:product_variants,sku'],
            'price_adjustment' => ['nullable', 'numeric'],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($product, $validated, $inventoryService, $request) {
            $variant = ProductVariant::query()->create([
                'product_id' => $product->id,
                'variant_name' => trim($validated['variant_name']),
                'variant_value' => trim($validated['variant_value']),
                'sku' => trim($validated['sku']),
                'price_adjustment' => (float) ($validated['price_adjustment'] ?? 0),
                'stock' => (int) $validated['stock'],
                'reserved_stock' => 0,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $inventoryService->logInitialStock($product, $variant, 'Stok awal saat penambahan varian', $request->user());
            $inventoryService->syncProductStockFromVariants($product);
        });

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil ditambahkan.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ], 201);
    }

    public function updateVariant(Request $request, int $id, int $variantId, InventoryService $inventoryService): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $variant = ProductVariant::query()->where('product_id', $product->id)->findOrFail($variantId);

        $validated = $request->validate([
            'variant_name' => ['sometimes', 'string', 'max:80'],
            'variant_value' => ['sometimes', 'string', 'max:100'],
            'sku' => ['sometimes', 'string', 'max:100', "unique:product_variants,sku,{$variant->id}"],
            'price_adjustment' => ['nullable', 'numeric'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $newStock = isset($validated['stock']) ? (int) $validated['stock'] : null;
        unset($validated['stock']);

        DB::transaction(function () use ($product, $variant, $validated, $newStock, $inventoryService, $request) {
            $variant->update($validated);

            // Goes through the service so the change is locked, checked against reservations and logged.
            if ($newStock !== null && $newStock !== (int) $variant->stock) {
                $inventoryService->adjustStock(
                    $product,
                    $variant,
                    InventoryTransactionType::ADJUSTMENT,
                    $newStock,
                    'Perubahan stok varian melalui form produk',
                    $request->user()
                );
            }

            $inventoryService->syncProductStockFromVariants($product);
        });

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil diperbarui.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ]);
    }

    public function deleteVariant(int $id, int $variantId, InventoryService $inventoryService): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $variant = ProductVariant::query()->where('product_id', $product->id)->findOrFail($variantId);

        if ($variant->reserved_stock > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Varian yang memiliki stok tereservasi tidak dapat dihapus.',
            ], 422);
        }

        DB::transaction(function () use ($product, $variant, $inventoryService) {
            $variant->delete();
            $inventoryService->syncProductStockFromVariants($product);
        });

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil dihapus.',
            'data' => $this->formatAdminProduct($product->fresh(['category', 'images', 'variants'])),
        ]);
    }

    private function deleteUnusedStorageFile(?string $path, int $excludingImageId): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $stillUsed = ProductImage::query()
            ->where('image_path', $path)
            ->where('id', '!=', $excludingImageId)
            ->exists();

        if (! $stillUsed && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function syncBundleItems(Product $product, array $items): void
    {
        $product->bundleItems()->delete();

        foreach (array_values($items) as $idx => $raw) {
            $itemProductId = ! empty($raw['item_product_id']) ? (int) $raw['item_product_id'] : null;
            if ($itemProductId === $product->id) {
                throw ValidationException::withMessages([
                    'bundle_items' => ['Paket tidak dapat berisi dirinya sendiri.'],
                ]);
            }

            $itemVariantId = ! empty($raw['item_variant_id']) ? (int) $raw['item_variant_id'] : null;
            if ($itemVariantId && $itemProductId) {
                $validVariant = ProductVariant::query()
                    ->whereKey($itemVariantId)
                    ->where('product_id', $itemProductId)
                    ->exists();
                if (! $validVariant) {
                    $itemVariantId = null;
                }
            } else {
                $itemVariantId = null;
            }

            ProductBundleItem::query()->create([
                'bundle_product_id' => $product->id,
                'item_product_id' => $itemProductId,
                'item_variant_id' => $itemVariantId,
                'item_name' => trim((string) $raw['item_name']),
                'item_price' => isset($raw['item_price']) && $raw['item_price'] !== '' ? (float) $raw['item_price'] : null,
                'quantity' => max(1, (int) ($raw['quantity'] ?? 1)),
                'notes' => ! empty($raw['notes']) ? trim((string) $raw['notes']) : null,
                'sort_order' => $idx + 1,
            ]);
        }
    }

    private function formatAdminProduct(Product $p): array
    {
        $p->loadMissing(['category', 'images', 'variants', 'bundleItems.itemProduct']);

        return array_merge($p->toArray(), [
            'available_stock' => $p->available_stock,
            'preorder_remaining' => $p->preorder_remaining,
            'can_preorder' => $p->can_preorder,
            'primary_image_url' => $p->primary_image_url,
            'bundle_items_total_value' => $p->is_bundle ? $p->bundle_items_total_value : 0.0,
            'bundle_items' => $p->bundleItems->map(fn (ProductBundleItem $item) => [
                'id' => $item->id,
                'item_product_id' => $item->item_product_id,
                'item_variant_id' => $item->item_variant_id,
                'item_name' => $item->item_name,
                'item_price' => $item->item_price !== null ? (float) $item->item_price : null,
                'quantity' => (int) $item->quantity,
                'notes' => $item->notes,
            ])->values()->all(),
            'images' => $p->images->map(fn (ProductImage $img) => array_merge($img->toArray(), [
                'url' => $img->image_url,
            ]))->values()->all(),
        ]);
    }

    public function adjustStock(Request $request, int $id, InventoryService $inventoryService): JsonResponse
    {
        $validated = $request->validate([
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'type' => ['required', Rule::in([
                InventoryTransactionType::IN->value,
                InventoryTransactionType::OUT->value,
                InventoryTransactionType::ADJUSTMENT->value,
            ])],
            'quantity' => ['required', 'integer', 'min:0'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $product = Product::query()->findOrFail($id);
        $variant = ! empty($validated['product_variant_id'])
            ? ProductVariant::query()->where('product_id', $product->id)->findOrFail((int) $validated['product_variant_id'])
            : null;

        $tx = $inventoryService->adjustStock(
            $product,
            $variant,
            InventoryTransactionType::from($validated['type']),
            (int) $validated['quantity'],
            $validated['note'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Stok produk berhasil disesuaikan.',
            'data' => [
                'transaction' => $tx,
                'product' => $product->fresh(),
            ],
        ]);
    }
}
