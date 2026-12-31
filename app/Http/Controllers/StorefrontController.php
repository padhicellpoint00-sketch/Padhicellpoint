<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ExchangeTransaction;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\RepairJob;
use App\Models\RepairStatusHistory;
use App\Models\Tenant;
use App\Models\UsedDevice;
use App\Services\AnalyticsService;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly StorefrontCatalogService $catalog,
        private readonly AnalyticsService $analytics,
    ) {
    }

    private function storeMeta(): ?array
    {
        return $this->catalog->cachedMeta();
    }

    private function resolveTenant(): ?Tenant
    {
        return $this->storeMeta()['tenant'] ?? null;
    }

    private function cachedActiveProducts(int $tenantId): Collection
    {
        return $this->catalog->cachedActiveProducts($tenantId);
    }

    private function cachedUsedDevices(int $tenantId): Collection
    {
        return $this->catalog->cachedUsedDevices($tenantId);
    }

    public function index(Request $request)
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $brands = $meta['brands'];
        $branches = $meta['branches'];

        $allActive = $this->cachedActiveProducts($tenant->id);

        $filtered = $allActive;
        if ($request->filled('category')) {
            $catSlug = (string) $request->input('category');
            $filtered = $filtered->filter(fn($p) => ($p->category->slug ?? '') === $catSlug);
        }

        if ($request->filled('brand')) {
            $brandSlug = (string) $request->input('brand');
            $filtered = $filtered->filter(fn($p) => ($p->brand->slug ?? '') === $brandSlug);
        }

        if ($request->boolean('deals')) {
            $filtered = $filtered->filter(fn($p) => (float) $p->mrp > (float) $p->selling_price);
        }

        if ($request->filled('search')) {
            $s = mb_strtolower(trim((string) $request->input('search')));
            $filtered = $filtered->filter(function ($p) use ($s) {
                return str_contains(mb_strtolower((string) $p->name), $s)
                    || str_contains(mb_strtolower((string) $p->sku), $s)
                    || str_contains(mb_strtolower((string) ($p->brand->name ?? '')), $s)
                    || str_contains(mb_strtolower((string) ($p->category->name ?? '')), $s);
            });
        }

        $sort = (string) $request->input('sort', 'featured');
        $sorted = match ($sort) {
            'price_asc' => $filtered->sortBy(fn($p) => (float) $p->selling_price)->values(),
            'price_desc' => $filtered->sortByDesc(fn($p) => (float) $p->selling_price)->values(),
            'newest' => $filtered->sortByDesc('id')->values(),
            'discount' => $filtered->sortByDesc(fn($p) => (float) $p->mrp - (float) $p->selling_price)->values(),
            default => $request->boolean('bestsellers')
                ? $filtered->sortByDesc(fn($p) => [(int) $p->is_featured, (int) $p->id])->values()
                : $filtered->values(),
        };

        $perPage = 16;
        $currentPage = max(1, (int) $request->input('page', 1));
        $products = new LengthAwarePaginator(
            $sorted->forPage($currentPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $featuredHero = $allActive->where('is_featured', true)->take(2)->values();
        if ($featuredHero->isEmpty()) {
            $featuredHero = $allActive->take(2)->values();
        }

        $categoryShelves = [
            [
                'title' => 'Top Smartphones',
                'subtitle' => '100% genuine smartphones with official GST invoice',
                'link' => route('shop.index', ['category' => 'smartphones']),
                'items' => $allActive->filter(fn($p) => ($p->category->slug ?? '') === 'smartphones')->take(5),
            ],
            [
                'title' => 'Apple Store',
                'subtitle' => 'iPhones, official adapters & certified repairs',
                'link' => route('shop.index', ['brand' => 'apple']),
                'items' => $allActive->filter(fn($p) => ($p->brand->slug ?? '') === 'apple')->take(5),
            ],
            [
                'title' => 'Samsung & OnePlus Flagships',
                'subtitle' => 'Galaxy S series, OnePlus 5G & OEM accessories',
                'link' => route('shop.index', ['category' => 'smartphones']),
                'items' => $allActive->filter(fn($p) => in_array($p->brand->slug ?? '', ['samsung', 'oneplus'], true))->take(5),
            ],
            [
                'title' => 'Smart Watches, Audio & Accessories',
                'subtitle' => 'ANC earbuds, smartwatches, GaN chargers & protective cases',
                'link' => route('shop.index', ['category' => 'accessories']),
                'items' => $allActive->filter(fn($p) => in_array($p->category->slug ?? '', ['wearables', 'accessories'], true))->take(5),
            ],
        ];

        $recentIds = collect(session('storefront_recent', []))->take(6)->all();
        $recentlyViewed = $recentIds
            ? $allActive->whereIn('id', $recentIds)->sortBy(fn($p) => array_search($p->id, $recentIds))->values()
            : collect();

        $usedDevices = $this->cachedUsedDevices($tenant->id)->take(5);

        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;
        $hasActiveFilter = $request->filled('category') || $request->filled('brand') || $request->filled('search') || $request->boolean('deals') || $request->boolean('bestsellers') || ($sort !== 'featured');

        return view('storefront.index', compact(
            'tenant',
            'company',
            'products',
            'categories',
            'brands',
            'branches',
            'featuredHero',
            'categoryShelves',
            'recentlyViewed',
            'usedDevices',
            'cartSummary',
            'wishlistIds',
            'waPhone',
            'catalog',
            'hasActiveFilter',
            'sort'
        ));
    }

    public function show(int $id)
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $branches = $meta['branches'];

        $allActive = $this->cachedActiveProducts($tenant->id);
        $product = $allActive->firstWhere('id', $id)
            ?? Product::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->with(['brand', 'category', 'variants.stockBalances', 'stockBalances', 'reviews' => fn($q) => $q->latest()])
                ->findOrFail($id);

        // Track Recently Viewed in Session
        $recent = collect(session('storefront_recent', []))
            ->reject(fn($pid) => (int) $pid === $product->id)
            ->prepend($product->id)
            ->take(8)
            ->values()
            ->all();
        session(['storefront_recent' => $recent]);

        // Frequently Bought Together (from cached active catalog)
        $bundleCandidates = $allActive
            ->filter(fn($p) => $p->id !== $product->id
                && in_array($p->category->slug ?? '', ['accessories', 'wearables'], true)
                && $this->catalog->liveStock($p) > 0)
            ->take(2)
            ->values();

        // Related Products (from cached active catalog)
        $relatedProducts = $allActive
            ->filter(fn($p) => $p->id !== $product->id
                && ($p->category_id === $product->category_id || $p->brand_id === $product->brand_id))
            ->take(5)
            ->values();

        $recentOtherIds = collect($recent)->reject(fn($pid) => (int) $pid === $product->id)->take(5)->all();
        $recentlyViewed = $recentOtherIds
            ? $allActive->whereIn('id', $recentOtherIds)->sortBy(fn($p) => array_search($p->id, $recentOtherIds))->values()
            : collect();

        $gallery = $this->catalog->galleryFor($product);
        $liveStock = $this->catalog->liveStock($product);
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        $reviews = $product->reviews;
        $reviewCount = $reviews->count();
        $avgRating = $reviewCount > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        return view('storefront.show', compact(
            'product',
            'tenant',
            'company',
            'categories',
            'branches',
            'gallery',
            'liveStock',
            'bundleCandidates',
            'relatedProducts',
            'recentlyViewed',
            'cartSummary',
            'wishlistIds',
            'waPhone',
            'catalog',
            'reviews',
            'reviewCount',
            'avgRating'
        ));
    }

    public function searchSuggestions(Request $request)
    {
        $tenant = $this->resolveTenant();
        $q = trim((string) $request->input('q', ''));
        if (!$tenant || mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $needle = mb_strtolower($q);
        $matches = $this->cachedActiveProducts($tenant->id)
            ->filter(function ($p) use ($needle) {
                return str_contains(mb_strtolower((string) $p->name), $needle)
                    || str_contains(mb_strtolower((string) ($p->brand->name ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($p->category->name ?? '')), $needle);
            })
            ->take(7)
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'brand' => $p->brand->name ?? '',
                'category' => $p->category->name ?? '',
                'price' => number_format((float) $p->selling_price, 0),
                'url' => route('shop.show', $p->id),
                'image' => $this->catalog->primaryImageFor($p),
            ])
            ->values();

        return response()->json($matches);
    }

    public function cart()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;
        $recommended = $this->cachedActiveProducts($tenant->id)->take(4);

        return view('storefront.cart', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog', 'recommended'));
    }

    public function addToCart(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'buy_now' => ['nullable', 'boolean'],
        ]);

        $product = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['variants', 'stockBalances'])
            ->findOrFail($data['product_id']);

        $variantId = $data['variant_id'] ?? null;
        if ($variantId && !$product->variants->contains('id', (int) $variantId)) {
            $variantId = null;
        }

        $available = $this->catalog->liveStock($product, $variantId ? (int) $variantId : null);
        if ($product->type !== 'service' && $available <= 0) {
            return back()->with('error', "{$product->name} is currently out of stock.");
        }

        $qty = (int) ($data['quantity'] ?? 1);
        $cart = session('storefront_cart', []);
        $key = $product->id . ':' . ($variantId ?? '0');

        $currentQty = (int) ($cart[$key]['quantity'] ?? 0);
        $maxAllowed = $product->type === 'service' ? 10 : $available;
        $newQty = min($maxAllowed, $currentQty + $qty);

        $cart[$key] = [
            'product_id' => $product->id,
            'variant_id' => $variantId ? (int) $variantId : null,
            'quantity' => $newQty,
        ];

        session(['storefront_cart' => $cart]);
        $this->analytics->track($tenant->id, 'add_to_cart', $request, [
            'product_id' => $product->id,
            'name' => $product->name,
            'quantity' => $qty,
        ]);

        if ($request->boolean('buy_now')) {
            return redirect()->route('shop.checkout');
        }

        if ($request->expectsJson()) {
            $summary = $this->catalog->hydrateCart($cart, $tenant->id);
            return response()->json([
                'ok' => true,
                'count' => $summary['count'],
                'message' => "{$product->name} added to Cart",
            ]);
        }

        return back()
            ->with('success', "{$product->name} added to your Cart.")
            ->with('track_event', [
                'name' => 'add_to_cart',
                'params' => [
                    'currency' => 'INR',
                    'value' => (float) $product->selling_price * $qty,
                    'items' => [['item_id' => (string) $product->id, 'item_name' => $product->name, 'quantity' => $qty]],
                ],
            ]);
    }

    public function addBundleToCart(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer'],
        ]);

        $cart = session('storefront_cart', []);
        $added = 0;

        $products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereIn('id', $data['product_ids'])
            ->with('stockBalances')
            ->get();

        foreach ($products as $product) {
            $available = $this->catalog->liveStock($product);
            if ($product->type !== 'service' && $available <= 0) {
                continue;
            }
            $key = $product->id . ':0';
            $maxAllowed = $product->type === 'service' ? 10 : $available;
            $cart[$key] = [
                'product_id' => $product->id,
                'variant_id' => null,
                'quantity' => min($maxAllowed, (int) ($cart[$key]['quantity'] ?? 0) + 1),
            ];
            $added++;
        }

        session(['storefront_cart' => $cart]);

        return redirect()->route('shop.cart')->with('success', "Added {$added} item(s) to your Cart.");
    }

    public function updateCart(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'key' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = session('storefront_cart', []);
        if (isset($cart[$data['key']])) {
            if ($data['quantity'] <= 0) {
                unset($cart[$data['key']]);
            } else {
                $entry = $cart[$data['key']];
                $product = Product::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->with('stockBalances')
                    ->find($entry['product_id']);
                if ($product) {
                    $max = $this->catalog->liveStock($product, $entry['variant_id']);
                    $cart[$data['key']]['quantity'] = min($data['quantity'], $product->type === 'service' ? 10 : max(1, $max));
                }
            }
            session(['storefront_cart' => $cart]);
        }

        return redirect()->route('shop.cart')->with('success', 'Cart updated.');
    }

    public function removeFromCart(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string']]);
        $cart = session('storefront_cart', []);
        unset($cart[$data['key']]);
        session(['storefront_cart' => $cart]);

        return redirect()->route('shop.cart')->with('success', 'Item removed from Cart.');
    }

    public function wishlist()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $wishlistIds = collect(session('storefront_wishlist', []))->map(fn($id) => (int) $id)->all();
        $products = $wishlistIds
            ? $this->cachedActiveProducts($tenant->id)->whereIn('id', $wishlistIds)->values()
            : collect();

        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.wishlist', compact('tenant', 'company', 'categories', 'products', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog'));
    }

    public function toggleWishlist(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer']]);
        $wishlist = collect(session('storefront_wishlist', []))->map(fn($id) => (int) $id);

        if ($wishlist->contains((int) $data['product_id'])) {
            $wishlist = $wishlist->reject(fn($id) => $id === (int) $data['product_id'])->values();
            $message = 'Removed from Wish List.';
        } else {
            $wishlist = $wishlist->push((int) $data['product_id'])->unique()->values();
            $message = 'Saved to Wish List.';
        }

        session(['storefront_wishlist' => $wishlist->all()]);

        return back()->with('success', $message);
    }

    public function checkout()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $branches = $meta['branches'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);

        if ($cartSummary['count'] === 0) {
            return redirect()->route('shop.cart')->with('error', 'Your cart is empty. Add items before checking out.');
        }

        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.checkout', compact('tenant', 'company', 'categories', 'branches', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog'));
    }

    public function placeOrder(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        if ($cartSummary['count'] === 0) {
            return redirect()->route('shop.cart')->with('error', 'Your cart is empty.');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:250'],
            'city' => ['required', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'max:12'],
            'payment_method' => ['required', 'in:cod,upi,store_pickup'],
        ]);

        $branchId = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->value('id');

        $customer = $this->resolveStoreCustomer($tenant->id, $data);

        $orderNumber = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
        $itemsPayload = collect($cartSummary['items'])->map(fn($item) => [
            'product_id' => $item['product']->id,
            'variant_id' => $item['variant']?->id,
            'name' => $item['product']->name,
            'variant' => $item['variant']?->name,
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
            'line_total' => $item['line_total'],
            'image' => $item['image'],
        ])->all();

        $onlineOrder = OnlineOrder::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchId,
            'customer_id' => $customer->id,
            'order_number' => $orderNumber,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'address' => $data['address'],
            'city' => $data['city'],
            'pincode' => $data['pincode'],
            'payment_method' => $data['payment_method'],
            'items' => $itemsPayload,
            'subtotal' => $cartSummary['subtotal'],
            'savings' => $cartSummary['savings'],
            'status' => 'pending',
        ]);

        $order = [
            'order_number' => $orderNumber,
            'placed_at' => $onlineOrder->created_at?->format('d M Y, h:i A') ?? now()->format('d M Y, h:i A'),
            'customer' => $data,
            'items' => $itemsPayload,
            'subtotal' => $cartSummary['subtotal'],
            'savings' => $cartSummary['savings'],
            'status' => $onlineOrder->statusLabel(),
        ];

        $orders = collect(session('storefront_orders', []))->prepend($order)->take(10)->all();
        session([
            'storefront_orders' => $orders,
            'storefront_cart' => [],
        ]);

        $this->analytics->track($tenant->id, 'purchase', $request, [
            'order_number' => $orderNumber,
            'value' => (float) $cartSummary['subtotal'],
        ]);

        return redirect()->route('shop.orders')
            ->with('success', "Order {$orderNumber} sent to Padhi Cell Point Admin for approval!")
            ->with('track_event', [
                'name' => 'purchase',
                'params' => [
                    'transaction_id' => $orderNumber,
                    'currency' => 'INR',
                    'value' => (float) $cartSummary['subtotal'],
                ],
            ]);
    }

    public function orders()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);

        $sessionOrders = collect(session('storefront_orders', []));
        $orderNumbers = $sessionOrders->pluck('order_number')->filter()->values()->all();
        $loggedCustomer = Auth::guard('customer')->user();

        if ($loggedCustomer) {
            $customerDbOrders = OnlineOrder::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where(function ($q) use ($loggedCustomer) {
                    $q->where('customer_id', $loggedCustomer->id)
                        ->orWhere('customer_phone', $loggedCustomer->phone);
                })
                ->with('sale')
                ->latest('id')
                ->get();

            $orders = $customerDbOrders->map(fn(OnlineOrder $o) => [
                'order_number' => $o->order_number,
                'placed_at' => $o->created_at?->format('d M Y, h:i A') ?? '',
                'customer' => [
                    'customer_name' => $o->customer_name,
                    'customer_phone' => $o->customer_phone,
                    'city' => $o->city,
                ],
                'items' => $o->items ?? [],
                'subtotal' => (float) $o->subtotal,
                'savings' => (float) $o->savings,
                'status' => $o->sale
                    ? "Approved & Billed (Invoice {$o->sale->invoice_number})"
                    : $o->statusLabel(),
            ])->all();
        } else {
            $dbOrders = $orderNumbers
                ? OnlineOrder::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->whereIn('order_number', $orderNumbers)
                    ->with('sale')
                    ->get()
                    ->keyBy('order_number')
                : collect();

            $orders = $sessionOrders->map(function (array $entry) use ($dbOrders) {
                $dbOrder = $dbOrders->get($entry['order_number'] ?? '');
                if ($dbOrder) {
                    $entry['status'] = $dbOrder->sale
                        ? "Approved & Billed (Invoice {$dbOrder->sale->invoice_number})"
                        : $dbOrder->statusLabel();
                }
                return $entry;
            })->all();
        }

        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.orders', compact('tenant', 'company', 'categories', 'cartSummary', 'wishlistIds', 'orders', 'waPhone', 'catalog'));
    }

    public function storeReview(Request $request, int $id)
    {
        $product = Product::withoutGlobalScope('tenant')->findOrFail($id);

        $data = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        ProductReview::create([
            'tenant_id' => $product->tenant_id,
            'product_id' => $product->id,
            'reviewer_name' => $data['reviewer_name'],
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'],
            'is_verified_purchase' => false,
        ]);

        StorefrontCatalogService::bustCache();

        return redirect()->route('shop.show', ['id' => $product->id, '#reviews'])->with('success', 'Thank you! Your review has been posted.');
    }

    public function usedPhones(Request $request)
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $branches = $meta['branches'];

        $devices = $this->cachedUsedDevices($tenant->id);
        if ($request->filled('brand')) {
            $needle = mb_strtolower(trim((string) $request->brand));
            $devices = $devices->filter(fn($d) => str_contains(mb_strtolower((string) $d->brand), $needle));
        }
        if ($request->filled('grading')) {
            $devices = $devices->filter(fn($d) => $d->grading === $request->grading);
        }
        $devices = $devices->values();

        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.used', compact('tenant', 'company', 'categories', 'branches', 'devices', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog'));
    }

    public function showSellForm()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $brands = $meta['brands'];
        $branches = $meta['branches'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;
        $submittedExchange = session('sell_request_submitted');

        return view('storefront.sell', compact('tenant', 'company', 'categories', 'brands', 'branches', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog', 'submittedExchange'));
    }

    public function submitSellRequest(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer'],
            'old_brand' => ['required', 'string', 'max:60'],
            'old_model' => ['required', 'string', 'max:100'],
            'imei1' => ['nullable', 'string', 'max:25'],
            'condition_screen' => ['required', 'in:Flawless,Minor Scratches,Cracked'],
            'condition_battery' => ['required', 'in:Healthy,Moderate,Poor'],
            'condition_body' => ['required', 'in:Like New,Scratches,Dented'],
            'functional_status' => ['required', 'in:Fully Functional,Minor Issues,Major Defect'],
            'accessories_received' => ['nullable', 'string', 'max:100'],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = !empty($data['branch_id'])
            ? Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->find($data['branch_id'])
            : Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->orderByDesc('is_main')->first();

        if (!$branch) {
            return back()->with('error', 'No store branch configured yet. Please contact the store on WhatsApp.')->withInput();
        }

        $customer = $this->resolveStoreCustomer($tenant->id, $data);

        $exchange = ExchangeTransaction::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'old_brand' => $data['old_brand'],
            'old_model' => $data['old_model'],
            'imei1' => !empty($data['imei1']) ? $data['imei1'] : ('ONLINE-' . now()->format('His')),
            'condition_screen' => $data['condition_screen'],
            'condition_battery' => $data['condition_battery'],
            'condition_body' => $data['condition_body'],
            'functional_status' => $data['functional_status'],
            'accessories_received' => $data['accessories_received'] ?? 'None',
            'estimated_value' => (float) ($data['estimated_value'] ?? 0),
            'approved_value' => 0,
            'notes' => trim("Online Sell Request by {$data['customer_name']} ({$data['customer_phone']}). " . ($data['notes'] ?? '')),
            'status' => 'pending',
        ]);

        $this->analytics->track($tenant->id, 'generate_lead_sell', $request, [
            'exchange_id' => $exchange->id,
            'device' => "{$exchange->old_brand} {$exchange->old_model}",
        ]);

        return redirect()->route('shop.sell')
            ->with('success', "Sell request #EX-{$exchange->id} submitted! Our evaluation team will verify your {$exchange->old_brand} {$exchange->old_model}.")
            ->with('track_event', [
                'name' => 'generate_lead',
                'params' => ['lead_type' => 'sell_phone', 'currency' => 'INR', 'value' => (float) $exchange->estimated_value],
            ])
            ->with('sell_request_submitted', [
                'id' => $exchange->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'branch_name' => $branch->name,
                'device' => "{$exchange->old_brand} {$exchange->old_model}",
                'estimated_value' => (float) $exchange->estimated_value,
            ]);
    }

    public function showRepairForm()
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $brands = $meta['brands'];
        $branches = $meta['branches'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.repair', compact('tenant', 'company', 'categories', 'brands', 'branches', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog'));
    }

    public function submitRepairRequest(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:100'],
            'issue_type' => ['required', 'string', 'max:80'],
            'reported_problem' => ['required', 'string', 'max:1000'],
            'imei' => ['nullable', 'string', 'max:25'],
            'service_mode' => ['required', 'in:walk_in_30min,pickup_request'],
            'warranty_status' => ['required', 'in:out_of_warranty,under_store_warranty,under_brand_warranty'],
        ]);

        $branch = !empty($data['branch_id'])
            ? Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->find($data['branch_id'])
            : Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->orderByDesc('is_main')->first();

        if (!$branch) {
            return back()->with('error', 'No service branch configured yet. Please contact the store on WhatsApp.')->withInput();
        }

        $customer = $this->resolveStoreCustomer($tenant->id, $data);

        $prefix = 'REP-' . now()->format('Ymd') . '-';
        $seq = RepairJob::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('job_number', 'like', $prefix . '%')
            ->count() + 1;

        $jobNumber = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        while (RepairJob::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('job_number', $jobNumber)->exists()) {
            $seq++;
            $jobNumber = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        }

        $modeLabel = $data['service_mode'] === 'pickup_request' ? 'Doorstep Pickup Requested' : 'Walk-In 30-Min Express';
        $estimateByIssue = match ($data['issue_type']) {
            'Display & Glass Repair' => 1499,
            'Battery Health Restoration' => 999,
            'Charging Port & Mic' => 699,
            default => 0,
        };

        $job = RepairJob::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'job_number' => $jobNumber,
            'brand' => $data['brand'],
            'model' => $data['model'],
            'imei' => $data['imei'] ?? null,
            'device_condition' => $modeLabel,
            'reported_problem' => "[{$data['issue_type']}] {$data['reported_problem']}",
            'warranty_status' => $data['warranty_status'],
            'estimated_cost' => $estimateByIssue,
            'status' => 'received',
            'received_at' => now(),
        ]);

        RepairStatusHistory::create([
            'repair_job_id' => $job->id,
            'status' => 'received',
            'notes' => "Online booking submitted ({$modeLabel}) at {$branch->name}.",
        ]);

        $this->analytics->track($tenant->id, 'generate_lead_repair', $request, [
            'job_number' => $job->job_number,
            'device' => "{$job->brand} {$job->model}",
        ]);

        return redirect()->route('shop.repair.track', ['job_number' => $job->job_number])
            ->with('success', "Repair booked! Your Ticket Number is {$job->job_number}.")
            ->with('track_event', [
                'name' => 'generate_lead',
                'params' => ['lead_type' => 'repair_booking', 'currency' => 'INR', 'value' => (float) $estimateByIssue],
            ]);
    }

    public function trackRepair(Request $request)
    {
        $meta = $this->storeMeta();
        if (!$meta) {
            return redirect()->route('login');
        }

        $tenant = $meta['tenant'];
        $company = $meta['company'];
        $categories = $meta['categories'];
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        $jobNumber = trim((string) $request->input('job_number', ''));
        $phone = trim((string) $request->input('phone', ''));
        $repairJob = null;
        $searched = $jobNumber !== '' || $phone !== '';

        if ($searched) {
            $query = RepairJob::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->with(['branch', 'customer', 'technician', 'items', 'histories']);

            if ($jobNumber !== '') {
                $query->where('job_number', $jobNumber);
            }
            if ($phone !== '') {
                $query->whereHas('customer', fn($q) => $q->where('phone', 'like', '%' . $phone . '%'));
            }

            $repairJob = $query->latest('id')->first();
        }

        return view('storefront.repair-track', compact(
            'tenant',
            'company',
            'categories',
            'cartSummary',
            'wishlistIds',
            'waPhone',
            'catalog',
            'repairJob',
            'jobNumber',
            'phone',
            'searched'
        ));
    }

    /**
     * Resolve logged-in storefront customer or match/create by phone, syncing delivery address if provided.
     */
    private function resolveStoreCustomer(int $tenantId, array $data): Customer
    {
        /** @var Customer|null $logged */
        $logged = Auth::guard('customer')->user();
        if ($logged && (int) $logged->tenant_id === $tenantId) {
            $updates = [];
            if (!empty($data['address']) && empty($logged->address)) {
                $updates['address'] = $data['address'];
            }
            if (!empty($data['city']) && empty($logged->city)) {
                $updates['city'] = $data['city'];
            }
            if (!empty($data['pincode']) && empty($logged->pincode)) {
                $updates['pincode'] = $data['pincode'];
            }
            if ($updates) {
                $logged->update($updates);
            }
            return $logged;
        }

        return Customer::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenantId, 'phone' => $data['customer_phone']],
            [
                'name' => $data['customer_name'],
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'customer_type' => 'retail',
            ]
        );
    }

    /**
     * Serve database-persisted product photos with immutable 30-day browser & CDN caching
     * so storefront HTML stays lightweight instead of embedding megabytes of inline base64.
     */
    public function productImage(int $id, Request $request)
    {
        $v = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->query('v', '0'));
        $etag = '"' . md5("{$id}:{$v}") . '"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'Cache-Control' => 'public, max-age=2592000, immutable',
                'ETag' => $etag,
            ]);
        }

        $cached = Cache::remember("storefront:img:{$id}:{$v}", 86400, function () use ($id) {
            $raw = Product::withoutGlobalScope('tenant')->where('id', $id)->value('image_path');
            if (!$raw || !str_starts_with((string) $raw, 'data:image/')) {
                return null;
            }
            if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', (string) $raw, $m)) {
                $bin = base64_decode($m[2], true);
                if ($bin !== false) {
                    return ['mime' => $m[1], 'body' => $bin];
                }
            }
            return null;
        });

        if (!$cached) {
            return redirect(asset('images/hero-flagship-3d.webp'));
        }

        return response($cached['body'], 200, [
            'Content-Type' => $cached['mime'],
            'Cache-Control' => 'public, max-age=2592000, immutable',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
