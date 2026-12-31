<?php

namespace App\Services;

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
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;

class StorefrontCatalogService
{
    private ?int $requestVersion = null;
    private ?array $requestMeta = null;
    private array $requestProducts = [];
    private array $requestUsed = [];

    public static function cacheVersion(): int
    {
        return (int) Cache::get('storefront:v', 1);
    }

    public static function bustCache(): void
    {
        $v = (int) Cache::get('storefront:v', 1);
        Cache::forever('storefront:v', $v + 1);
    }

    /**
     * Load active branches for the Admin ERP using scalar-only cache arrays
     * so PostgreSQL/database cache drivers never fail unserializing Eloquent models.
     */
    public static function cachedAdminBranches(?int $tenantId): \Illuminate\Support\Collection
    {
        if (!$tenantId) {
            return collect();
        }

        $rows = Cache::remember("admin:branches_raw:{$tenantId}", 600, function () use ($tenantId) {
            return Branch::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->orderByDesc('is_main')
                ->orderBy('id')
                ->get(['id', 'name', 'code', 'is_main'])
                ->map(fn (Branch $b) => [
                    'id' => (int) $b->id,
                    'name' => (string) $b->name,
                    'code' => (string) $b->code,
                    'is_main' => (bool) $b->is_main,
                ])
                ->all();
        });

        return collect($rows)->map(fn (array $row) => (object) $row);
    }

    public static function bustAdminBranches(?int $tenantId): void
    {
        if ($tenantId) {
            Cache::forget("admin:branches:{$tenantId}");
            Cache::forget("admin:branches_raw:{$tenantId}");
        }
        self::bustCache();
    }

    private function currentVersion(): int
    {
        return $this->requestVersion ??= self::cacheVersion();
    }
    /**
     * Resolve multiple studio product image angles for a given product.
     *
     * @return array<int, array{url: string, label: string}>
     */
    public function galleryFor(Product $product): array
    {
        if (!empty($product->image_path)) {
            $imgPath = (string) $product->image_path;
            if (str_starts_with($imgPath, 'data:image/') || str_starts_with($imgPath, '__db_img:')) {
                $vTag = str_starts_with($imgPath, '__db_img:')
                    ? substr($imgPath, 9)
                    : substr(md5($imgPath), 0, 10);

                return [
                    ['url' => route('shop.image', ['id' => $product->id, 'v' => $vTag]), 'label' => $product->name],
                ];
            }

            $customUrl = str_starts_with($imgPath, 'http')
                ? $imgPath
                : asset('storage/' . ltrim($imgPath, '/'));

            return [
                ['url' => $customUrl, 'label' => $product->name],
            ];
        }

        $name = strtolower($product->name);
        $brand = strtolower($product->brand->name ?? '');

        if (str_contains($name, 'watch')) {
            return [
                ['url' => asset('images/smartwatch-studio.webp'), 'label' => 'Front Dial View'],
                ['url' => asset('images/earbuds-3d.webp'), 'label' => 'Ecosystem Pairing'],
                ['url' => asset('images/charger-studio.webp'), 'label' => 'Fast Charging Kit'],
            ];
        }

        if (str_contains($name, 'buds') || str_contains($name, 'airpods') || str_contains($name, 'audio')) {
            return [
                ['url' => asset('images/earbuds-3d.webp'), 'label' => 'Earbuds & Case'],
                ['url' => asset('images/charger-studio.webp'), 'label' => 'USB-C Charging'],
            ];
        }

        if (
            str_contains($name, 'adapter') ||
            str_contains($name, 'charger') ||
            str_contains($name, 'cable') ||
            str_contains($name, 'case') ||
            str_contains($name, 'battery') ||
            str_contains($name, 'port')
        ) {
            return [
                ['url' => asset('images/charger-studio.webp'), 'label' => 'Accessory View'],
            ];
        }

        if (str_contains($brand, 'apple') || str_contains($name, 'iphone')) {
            return [
                ['url' => asset('images/featured-desert-dual.webp'), 'label' => 'Front & Camera Array'],
                ['url' => asset('images/hero-dual-phones.webp'), 'label' => 'Display & Rear Profile'],
                ['url' => asset('images/featured-iphone-3d.webp'), 'label' => 'Titanium Edge View'],
                ['url' => asset('images/hero-flagship-3d.webp'), 'label' => 'Studio Angle'],
            ];
        }

        if ($product->type === 'serialized' || ($product->category->slug ?? '') === 'smartphones') {
            return [
                ['url' => asset('images/oneplus-studio.webp'), 'label' => 'Front & Camera Array'],
                ['url' => asset('images/hero-dual-phones.webp'), 'label' => 'Display & Rear Profile'],
                ['url' => asset('images/hero-flagship-3d.webp'), 'label' => 'Studio Angle'],
                ['url' => asset('images/featured-iphone-3d.webp'), 'label' => 'Edge-to-Edge Display'],
            ];
        }

        return [
            ['url' => asset('images/hero-flagship-3d.webp'), 'label' => 'Product View'],
        ];
    }

    public function primaryImageFor(Product $product): string
    {
        return $this->galleryFor($product)[0]['url'];
    }

    public function liveStock(Product $product, ?int $variantId = null): int
    {
        if ($product->type === 'service') {
            return 99;
        }

        $balances = $product->relationLoaded('stockBalances')
            ? $product->stockBalances
            : $product->stockBalances()->get();

        if ($variantId !== null) {
            $variantQty = (int) $balances->where('variant_id', $variantId)->sum('quantity');
            if ($variantQty > 0) {
                return $variantQty;
            }
        }

        return max(0, (int) $balances->sum('quantity'));
    }

    public function effectivePrice(Product $product, ?ProductVariant $variant = null): float
    {
        if ($variant && (float) $variant->selling_price > 0) {
            return (float) $variant->selling_price;
        }

        return (float) $product->selling_price;
    }

    public function effectiveMrp(Product $product, ?ProductVariant $variant = null): float
    {
        $price = $this->effectivePrice($product, $variant);
        $mrp = ($variant && (float) $variant->mrp > 0)
            ? (float) $variant->mrp
            : (float) $product->mrp;

        return $mrp > $price ? $mrp : $price;
    }

    public function whatsappNumber(?Company $company): string
    {
        $raw = preg_replace('/[^0-9]/', '', $company->phone ?? '9827375875');
        if ($raw === '') {
            $raw = '9827375875';
        }

        return str_starts_with($raw, '91') ? $raw : '91' . $raw;
    }

    /**
     * Hydrate session cart entries against live database products and stock.
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, quantity: int}>  $rawCart
     * @return array{items: array<int, array<string, mixed>>, count: int, subtotal: float, mrp_total: float, savings: float}
     */
    public function hydrateCart(array $rawCart, int $tenantId): array
    {
        if (empty($rawCart)) {
            return [
                'items' => [],
                'count' => 0,
                'subtotal' => 0.0,
                'mrp_total' => 0.0,
                'savings' => 0.0,
            ];
        }

        $productIds = collect($rawCart)->pluck('product_id')->unique()->values();
        $products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereIn('id', $productIds)
            ->with(['brand', 'category', 'variants', 'stockBalances'])
            ->get()
            ->keyBy('id');

        $items = [];
        $count = 0;
        $subtotal = 0.0;
        $mrpTotal = 0.0;

        foreach ($rawCart as $key => $entry) {
            $product = $products->get((int) ($entry['product_id'] ?? 0));
            if (!$product) {
                continue;
            }

            $variantId = isset($entry['variant_id']) && $entry['variant_id'] ? (int) $entry['variant_id'] : null;
            $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
            $maxStock = $this->liveStock($product, $variant?->id);
            if ($product->type !== 'service' && $maxStock <= 0) {
                continue;
            }

            $qty = max(1, min((int) ($entry['quantity'] ?? 1), $product->type === 'service' ? 10 : $maxStock));
            $unitPrice = $this->effectivePrice($product, $variant);
            $unitMrp = $this->effectiveMrp($product, $variant);
            $lineTotal = $unitPrice * $qty;
            $lineMrp = $unitMrp * $qty;

            $items[] = [
                'key' => $key,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $qty,
                'max_stock' => $maxStock,
                'unit_price' => $unitPrice,
                'unit_mrp' => $unitMrp,
                'line_total' => $lineTotal,
                'image' => $this->primaryImageFor($product),
            ];

            $count += $qty;
            $subtotal += $lineTotal;
            $mrpTotal += $lineMrp;
        }

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'mrp_total' => $mrpTotal,
            'savings' => max(0.0, $mrpTotal - $subtotal),
        ];
    }

    public function imageForUsedDevice(UsedDevice $device): string
    {
        $brand = strtolower($device->brand);
        $model = strtolower($device->model);

        if (str_contains($brand, 'apple') || str_contains($model, 'iphone')) {
            return asset('images/featured-desert-dual.webp');
        }

        if (str_contains($brand, 'oneplus')) {
            return asset('images/oneplus-studio.webp');
        }

        return asset('images/hero-dual-phones.webp');
    }

    public function gradeLabel(string $grading): string
    {
        return match ($grading) {
            'A_flawless' => 'Grade A · Like New',
            'B_good' => 'Grade B · Very Good',
            'C_fair' => 'Grade C · Good Value',
            default => 'Inspected',
        };
    }

    private function rebuild(string $modelClass, array $attrs): mixed
    {
        return (new $modelClass())->newFromBuilder($attrs);
    }

    /**
     * Load tenant, company, categories, brands, and branches using scalar-only cache arrays.
     *
     * @return array{tenant: Tenant, company: ?Company, categories: EloquentCollection, brands: EloquentCollection, branches: EloquentCollection}|null
     */
    public function cachedMeta(): ?array
    {
        if ($this->requestMeta !== null) {
            return $this->requestMeta;
        }

        $v = $this->currentVersion();

        $payload = Cache::remember("storefront:v{$v}:meta_raw", 600, function () {
            $tenant = Tenant::with('company')->first();
            if (!$tenant) {
                return null;
            }

            return [
                'tenant' => $tenant->getAttributes(),
                'company' => $tenant->company?->getAttributes(),
                'categories' => Category::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('is_active', true)
                    ->withCount(['products' => fn($q) => $q->withoutGlobalScope('tenant')->where('is_active', true)])
                    ->get()
                    ->map->getAttributes()
                    ->all(),
                'brands' => Brand::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('is_active', true)
                    ->get()
                    ->map->getAttributes()
                    ->all(),
                'branches' => Branch::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('is_active', true)
                    ->get()
                    ->map->getAttributes()
                    ->all(),
            ];
        });

        if (!$payload) {
            return null;
        }

        $company = $payload['company'] ? $this->rebuild(Company::class, $payload['company']) : null;
        $tenant = $this->rebuild(Tenant::class, $payload['tenant']);
        $tenant->setRelation('company', $company);

        return $this->requestMeta = [
            'tenant' => $tenant,
            'company' => $company,
            'categories' => new EloquentCollection(array_map(fn($a) => $this->rebuild(Category::class, $a), $payload['categories'])),
            'brands' => new EloquentCollection(array_map(fn($a) => $this->rebuild(Brand::class, $a), $payload['brands'])),
            'branches' => new EloquentCollection(array_map(fn($a) => $this->rebuild(Branch::class, $a), $payload['branches'])),
        ];
    }

    /**
     * Load active storefront products (with relations) using scalar-only cache arrays.
     */
    public function cachedActiveProducts(int $tenantId): EloquentCollection
    {
        if (isset($this->requestProducts[$tenantId])) {
            return $this->requestProducts[$tenantId];
        }

        $v = $this->currentVersion();

        $rows = Cache::remember("storefront:v{$v}:products_raw:{$tenantId}", 600, function () use ($tenantId) {
            return Product::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->with(['brand', 'category', 'variants.stockBalances', 'stockBalances', 'reviews' => fn($q) => $q->latest()])
                ->orderByDesc('is_featured')
                ->latest('id')
                ->get()
                ->map(function (Product $p) {
                    $attrs = $p->getAttributes();
                    if (!empty($attrs['image_path']) && str_starts_with((string) $attrs['image_path'], 'data:image/')) {
                        $attrs['image_path'] = '__db_img:' . substr(md5((string) $attrs['image_path']), 0, 10);
                    }

                    return [
                        'attrs' => $attrs,
                        'brand' => $p->brand?->getAttributes(),
                        'category' => $p->category?->getAttributes(),
                        'variants' => $p->variants->map(fn($var) => [
                            'attrs' => $var->getAttributes(),
                            'stocks' => $var->stockBalances->map->getAttributes()->all(),
                        ])->all(),
                        'stocks' => $p->stockBalances->map->getAttributes()->all(),
                        'reviews' => $p->reviews->map->getAttributes()->all(),
                    ];
                })
                ->all();
        });

        return $this->requestProducts[$tenantId] = new EloquentCollection(array_map(function (array $row) {
            $product = $this->rebuild(Product::class, $row['attrs']);
            $product->setRelation('brand', $row['brand'] ? $this->rebuild(Brand::class, $row['brand']) : null);
            $product->setRelation('category', $row['category'] ? $this->rebuild(Category::class, $row['category']) : null);
            $product->setRelation('variants', new EloquentCollection(array_map(function (array $vr) {
                $var = $this->rebuild(ProductVariant::class, $vr['attrs']);
                $var->setRelation('stockBalances', new EloquentCollection(array_map(fn($s) => $this->rebuild(StockBalance::class, $s), $vr['stocks'])));
                return $var;
            }, $row['variants'])));
            $product->setRelation('stockBalances', new EloquentCollection(array_map(fn($s) => $this->rebuild(StockBalance::class, $s), $row['stocks'])));
            $product->setRelation('reviews', new EloquentCollection(array_map(fn($r) => $this->rebuild(ProductReview::class, $r), $row['reviews'])));
            return $product;
        }, $rows));
    }

    /**
     * Load available certified used devices using scalar-only cache arrays.
     */
    public function cachedUsedDevices(int $tenantId): EloquentCollection
    {
        if (isset($this->requestUsed[$tenantId])) {
            return $this->requestUsed[$tenantId];
        }

        $v = $this->currentVersion();

        $rows = Cache::remember("storefront:v{$v}:used_raw:{$tenantId}", 600, function () use ($tenantId) {
            return UsedDevice::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['in_stock', 'refurbished'])
                ->with('branch')
                ->latest('id')
                ->get()
                ->map(fn(UsedDevice $d) => [
                    'attrs' => $d->getAttributes(),
                    'branch' => $d->branch?->getAttributes(),
                ])
                ->all();
        });

        return $this->requestUsed[$tenantId] = new EloquentCollection(array_map(function (array $row) {
            $used = $this->rebuild(UsedDevice::class, $row['attrs']);
            $used->setRelation('branch', $row['branch'] ? $this->rebuild(Branch::class, $row['branch']) : null);
            return $used;
        }, $rows));
    }
}
