<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\InventoryTransactionType;
use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use App\Support\HeritageAssetGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()->with(['category', 'variants', 'images']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->boolean('low_stock')) {
            $query->whereRaw('(stock - reserved_stock) <= min_stock_threshold');
        }

        $products = $query->latest()->paginate(min(100, max(1, (int) $request->integer('per_page', 30))));

        return response()->json([
            'success' => true,
            'data' => collect($products->items())->map(fn (Product $p) => array_merge($p->toArray(), [
                'available_stock' => $p->available_stock,
                'preorder_remaining' => $p->preorder_remaining,
                'can_preorder' => $p->can_preorder,
                'primary_image_url' => $p->primary_image_url,
            ])),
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
            'is_preorder' => ['boolean'],
            'preorder_mode' => ['nullable', Rule::in(['always', 'when_out_of_stock'])],
            'preorder_estimate' => ['nullable', 'string', 'max:150'],
            'preorder_quota' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $product = DB::transaction(function () use ($validated, $request) {
            $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
            if (Product::query()->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }
            $validated['slug'] = $slug;

            $product = Product::query()->create($validated);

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
                $product->category?->name ?? 'Milad 2 Abad',
                1
            );

            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_path' => $imgPath,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            return $product->load(['category', 'images', 'variants']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product,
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

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product->fresh(['category', 'images', 'variants']),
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
