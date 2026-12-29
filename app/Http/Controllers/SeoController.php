<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function __construct(private readonly StorefrontCatalogService $catalog)
    {
    }

    public function sitemap(): Response
    {
        $meta = $this->catalog->cachedMeta();
        $tenantId = $meta['tenant']->id ?? 1;

        $products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $staticUrls = [
            ['loc' => route('shop.index'), 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('shop.used'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('shop.sell'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('shop.repair'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('shop.repair.track'), 'changefreq' => 'weekly', 'priority' => '0.6'],
            ['loc' => route('privacy.policy'), 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => route('terms.show'), 'changefreq' => 'monthly', 'priority' => '0.4'],
        ];

        $xml = view('seo.sitemap', [
            'staticUrls' => $staticUrls,
            'products' => $products,
            'today' => now()->toAtomString(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /shop',
            'Allow: /privacy-policy',
            'Allow: /terms',
            'Disallow: /login',
            'Disallow: /dashboard',
            'Disallow: /pos',
            'Disallow: /orders',
            'Disallow: /products',
            'Disallow: /inventory',
            'Disallow: /repairs',
            'Disallow: /exchange',
            'Disallow: /purchases',
            'Disallow: /suppliers',
            'Disallow: /customers',
            'Disallow: /accounting',
            'Disallow: /expenses',
            'Disallow: /reports',
            'Disallow: /settings',
            'Disallow: /superadmin',
            'Disallow: /shop/cart',
            'Disallow: /shop/checkout',
            'Disallow: /shop/wishlist',
            'Disallow: /shop/orders',
            'Disallow: /shop/account',
            'Disallow: /shop/login',
            'Disallow: /shop/register',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
            '',
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function privacy()
    {
        $meta = $this->catalog->cachedMeta();
        $tenant = $meta['tenant'] ?? null;
        $company = $meta['company'] ?? null;
        $categories = $meta['categories'] ?? collect();
        $cartSummary = $tenant ? $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id) : ['count' => 0, 'items' => [], 'subtotal' => 0];
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);

        return view('storefront.legal.privacy', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'waPhone'));
    }

    public function terms()
    {
        $meta = $this->catalog->cachedMeta();
        $tenant = $meta['tenant'] ?? null;
        $company = $meta['company'] ?? null;
        $categories = $meta['categories'] ?? collect();
        $cartSummary = $tenant ? $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id) : ['count' => 0, 'items' => [], 'subtotal' => 0];
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);

        return view('storefront.legal.terms', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'waPhone'));
    }
}
