<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_active_products_and_categories_with_filters(): void
    {
        $catA = Category::query()->create(['name' => 'Busana', 'slug' => 'busana', 'sort_order' => 1, 'is_active' => true]);
        $catInactive = Category::query()->create(['name' => 'Arsip', 'slug' => 'arsip', 'sort_order' => 2, 'is_active' => false]);

        Product::query()->create([
            'category_id' => $catA->id,
            'name' => 'Koko Heritage',
            'slug' => 'koko-heritage',
            'sku' => 'SKU-1',
            'description' => 'Koko resmi milad',
            'price' => 200000,
            'discount_price' => 180000,
            'stock' => 20,
            'sold_count' => 15,
            'is_featured' => true,
            'is_active' => true,
        ]);

        Product::query()->create([
            'category_id' => $catA->id,
            'name' => 'Pin Nonaktif',
            'slug' => 'pin-nonaktif',
            'sku' => 'SKU-2',
            'description' => 'Tidak tampil',
            'price' => 50000,
            'stock' => 10,
            'is_active' => false,
        ]);

        Product::query()->create([
            'category_id' => $catInactive->id,
            'name' => 'Produk Kategori Nonaktif',
            'slug' => 'produk-cat-nonaktif',
            'sku' => 'SKU-3',
            'description' => 'Tidak tampil',
            'price' => 90000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'busana');

        $this->getJson('/api/v1/products?search=Koko')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'koko-heritage');

        $this->getJson('/api/v1/products/featured')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/products/koko-heritage')
            ->assertOk()
            ->assertJsonPath('data.effective_price', 180000);

        $this->getJson('/api/v1/products/pin-nonaktif')
            ->assertNotFound();
    }
}
