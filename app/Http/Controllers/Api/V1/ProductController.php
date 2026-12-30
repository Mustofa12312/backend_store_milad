<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(48, max(1, (int) $request->integer('per_page', 12)));

        $query = Product::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->active())
            ->with(['category', 'images', 'activeVariants', 'bundleItems']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categorySlug = trim((string) $request->query('category', ''))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($request->filled('bundle')) {
            $query->where('is_bundle', $request->boolean('bundle'));
        }

        if ($request->boolean('preorder') || $request->query('availability') === 'preorder') {
            $query->where('is_preorder', true)
                ->where(function ($q) {
                    $q->where('preorder_mode', 'always')
                        ->orWhereRaw('(stock - reserved_stock) <= 0');
                });
        } elseif ($request->query('availability') === 'ready') {
            $query->whereRaw('(stock - reserved_stock) > 0')
                ->where(function ($q) {
                    $q->where('is_preorder', false)
                        ->orWhere('preorder_mode', 'when_out_of_stock');
                });
        }

        if ($request->filled('min_price')) {
            $minPrice = (float) $request->query('min_price');
            $query->whereRaw('COALESCE(NULLIF(discount_price, 0), price) >= CAST(? AS DECIMAL(15,2))', [$minPrice]);
        }

        if ($request->filled('max_price')) {
            $maxPrice = (float) $request->query('max_price');
            $query->whereRaw('COALESCE(NULLIF(discount_price, 0), price) <= CAST(? AS DECIMAL(15,2))', [$maxPrice]);
        }

        $query = match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) DESC'),
            'best_seller' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            default => $query->latest(),
        };

        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function featured(): JsonResponse
    {
        $products = Product::query()
            ->active()
            ->featured()
            ->whereHas('category', fn ($q) => $q->active())
            ->with(['category', 'images', 'activeVariants', 'bundleItems'])
            ->latest()
            ->limit(8)
            ->get();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
        ]);
    }

    public function bestSellers(): JsonResponse
    {
        $products = Product::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->active())
            ->with(['category', 'images', 'activeVariants', 'bundleItems'])
            ->orderByDesc('sold_count')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'category',
                'images',
                'activeVariants',
                'bundleItems.itemProduct.images',
            ])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => new ProductDetailResource($product),
        ]);
    }
}
