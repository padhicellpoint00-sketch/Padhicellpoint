<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\UsedDevice;

class StorefrontCatalogService
{
    /**
     * Resolve multiple studio product image angles for a given product.
     *
     * @return array<int, array{url: string, label: string}>
     */
    public function galleryFor(Product $product): array
    {
        if (!empty($product->image_path)) {
            $customUrl = str_starts_with($product->image_path, 'http')
                ? $product->image_path
                : asset('storage/' . ltrim($product->image_path, '/'));

            return [
                ['url' => $customUrl, 'label' => $product->name],
            ];
        }

        $name = strtolower($product->name);
        $brand = strtolower($product->brand->name ?? '');

        if (str_contains($name, 'watch')) {
            return [
                ['url' => asset('images/smartwatch-studio.jpg'), 'label' => 'Front Dial View'],
                ['url' => asset('images/earbuds-3d.jpg'), 'label' => 'Ecosystem Pairing'],
                ['url' => asset('images/charger-studio.jpg'), 'label' => 'Fast Charging Kit'],
            ];
        }

        if (str_contains($name, 'buds') || str_contains($name, 'airpods') || str_contains($name, 'audio')) {
            return [
                ['url' => asset('images/earbuds-3d.jpg'), 'label' => 'Earbuds & Case'],
                ['url' => asset('images/charger-studio.jpg'), 'label' => 'USB-C Charging'],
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
                ['url' => asset('images/charger-studio.jpg'), 'label' => 'Accessory View'],
            ];
        }

        if (str_contains($brand, 'apple') || str_contains($name, 'iphone')) {
            return [
                ['url' => asset('images/featured-desert-dual.jpg'), 'label' => 'Front & Camera Array'],
                ['url' => asset('images/hero-dual-phones.jpg'), 'label' => 'Display & Rear Profile'],
                ['url' => asset('images/featured-iphone-3d.jpg'), 'label' => 'Titanium Edge View'],
                ['url' => asset('images/hero-flagship-3d.jpg'), 'label' => 'Studio Angle'],
            ];
        }

        if ($product->type === 'serialized' || ($product->category->slug ?? '') === 'smartphones') {
            return [
                ['url' => asset('images/oneplus-studio.jpg'), 'label' => 'Front & Camera Array'],
                ['url' => asset('images/hero-dual-phones.jpg'), 'label' => 'Display & Rear Profile'],
                ['url' => asset('images/hero-flagship-3d.jpg'), 'label' => 'Studio Angle'],
                ['url' => asset('images/featured-iphone-3d.jpg'), 'label' => 'Edge-to-Edge Display'],
            ];
        }

        return [
            ['url' => asset('images/hero-flagship-3d.jpg'), 'label' => 'Product View'],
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
        $raw = preg_replace('/[^0-9]/', '', $company->phone ?? '9820154321');
        if ($raw === '') {
            $raw = '9820154321';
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
            return asset('images/featured-desert-dual.jpg');
        }

        if (str_contains($brand, 'oneplus')) {
            return asset('images/oneplus-studio.jpg');
        }

        return asset('images/hero-dual-phones.jpg');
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
}
