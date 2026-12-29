<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $frontendUrl = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
        $products = Product::query()->active()->select(['slug', 'updated_at'])->get();
        $categories = Category::query()->active()->select(['slug', 'updated_at'])->get();

        $xml = view('seo.sitemap', [
            'baseUrl' => $frontendUrl,
            'products' => $products,
            'categories' => $categories,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /panel',
            'Disallow: /api/',
            "Sitemap: {$baseUrl}/sitemap.xml",
            '',
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
