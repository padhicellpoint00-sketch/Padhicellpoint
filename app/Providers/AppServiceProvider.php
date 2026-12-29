<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\StockBalance;
use App\Models\Tenant;
use App\Models\UsedDevice;
use App\Services\StorefrontCatalogService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Invalidate public storefront cache whenever catalog, stock, reviews, or store settings change
        foreach ([
            Product::class,
            ProductVariant::class,
            StockBalance::class,
            Category::class,
            Brand::class,
            Branch::class,
            UsedDevice::class,
            ProductReview::class,
            Company::class,
            Tenant::class,
        ] as $modelClass) {
            $modelClass::saved(fn () => StorefrontCatalogService::bustCache());
            $modelClass::deleted(fn () => StorefrontCatalogService::bustCache());
        }
    }
}
