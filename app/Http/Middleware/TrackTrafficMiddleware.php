<?php

namespace App\Http\Middleware;

use App\Services\AnalyticsService;
use App\Services\StorefrontCatalogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackTrafficMiddleware
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly StorefrontCatalogService $catalog,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (
            $request->isMethod('GET') &&
            $response->getStatusCode() === 200 &&
            !$request->expectsJson() &&
            !$request->ajax() &&
            (
                $request->is('shop') ||
                $request->is('shop/*') ||
                $request->is('privacy-policy') ||
                $request->is('terms')
            ) &&
            !$request->is('shop/search-suggestions') &&
            !$request->is('shop/product-image/*')
        ) {
            $meta = $this->catalog->cachedMeta();
            $tenantId = $meta['tenant']->id ?? 1;
            $this->analytics->track($tenantId, 'page_view', $request);
        }
    }
}
