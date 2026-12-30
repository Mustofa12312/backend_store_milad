<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Cache plain arrays only: cache.serializable_classes=false blocks Eloquent objects on read.
        $categories = Cache::remember('public_categories_v2', 300, function () use ($request) {
            $rows = Category::query()
                ->active()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            return CategoryResource::collection($rows)->resolve($request);
        });

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function products(Request $request, string $slug): JsonResponse
    {
        $category = Category::query()->active()->where('slug', $slug)->firstOrFail();

        $perPage = min(48, max(1, (int) $request->integer('per_page', 12)));

        $query = $category->products()
            ->active()
            ->with(['category', 'images', 'activeVariants', 'bundleItems']);

        $query = match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) DESC'),
            'best_seller' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            default => $query->latest(),
        };

        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'category' => new CategoryResource($category),
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }
}
