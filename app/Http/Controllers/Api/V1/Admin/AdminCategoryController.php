<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\HeritageAssetGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $c) => array_merge($c->toArray(), [
                'image_url' => $c->image_url,
            ]));

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:categories,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $validated['slug'] = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        if (Category::query()->where('slug', $validated['slug'])->exists()) {
            $validated['slug'] .= '-'.Str::lower(Str::random(4));
        }

        $category = Category::query()->create($validated);

        if (! $category->image) {
            $category->update([
                'image' => HeritageAssetGenerator::generateCategoryImage($category->slug, $category->name),
            ]);
        }

        Cache::forget('public_categories_v2');

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => array_merge($category->fresh()->toArray(), ['image_url' => $category->image_url]),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:140', "unique:categories,slug,{$category->id}"],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        if (! empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $category->update($validated);
        Cache::forget('public_categories_v2');

        $fresh = $category->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => array_merge($fresh->toArray(), ['image_url' => $fresh->image_url]),
        ]);
    }

    public function uploadImage(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);

        $path = $request->file('image')->store('categories', 'public');
        $category->update(['image' => $path]);
        Cache::forget('public_categories_v2');

        $fresh = $category->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Gambar kategori berhasil diunggah.',
            'data' => array_merge($fresh->toArray(), ['image_url' => $fresh->image_url]),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $category = Category::query()->withCount('products')->findOrFail($id);
        if ($category->products_count > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori yang masih memiliki produk tidak dapat dihapus.',
            ], 422);
        }

        $category->delete();
        Cache::forget('public_categories_v2');

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }
}
