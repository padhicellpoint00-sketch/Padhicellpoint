<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ExchangeTransaction;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\RepairJob;
use App\Models\RepairStatusHistory;
use App\Models\Tenant;
use App\Models\UsedDevice;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function __construct(private readonly StorefrontCatalogService $catalog)
    {
    }

    private function resolveTenant(): ?Tenant
    {
        return Tenant::with('company')->first();
    }

    public function index(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $query = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['brand', 'category', 'variants.stockBalances', 'stockBalances', 'reviews']);

        if ($request->filled('category')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $request->category));
        }

        if ($request->filled('brand')) {
            $query->whereHas('brand', fn($q) => $q->where('slug', $request->brand));
        }

        if ($request->boolean('deals')) {
            $query->whereColumn('mrp', '>', 'selling_price');
        }

        if ($request->boolean('bestsellers')) {
            $query->orderByDesc('is_featured');
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%")
                    ->orWhereHas('brand', fn($bq) => $bq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('category', fn($cq) => $cq->where('name', 'like', "%{$s}%"));
            });
        }

        $sort = $request->input('sort', 'featured');
        match ($sort) {
            'price_asc' => $query->orderBy('selling_price', 'asc'),
            'price_desc' => $query->orderBy('selling_price', 'desc'),
            'newest' => $query->latest('id'),
            'discount' => $query->orderByRaw('(mrp - selling_price) DESC'),
            default => $query->orderByDesc('is_featured')->latest('id'),
        };

        $products = $query->paginate(16)->withQueryString();

        $categories = Category::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->withCount(['products' => fn($q) => $q->withoutGlobalScope('tenant')->where('is_active', true)])
            ->get();

        $brands = Brand::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $branches = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $company = $tenant->company;

        $allActive = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['brand', 'category', 'variants', 'stockBalances', 'reviews'])
            ->orderByDesc('is_featured')
            ->latest('id')
            ->get();

        $featuredHero = $allActive->where('is_featured', true)->take(2)->values();
        if ($featuredHero->isEmpty()) {
            $featuredHero = $allActive->take(2)->values();
        }

        $categoryShelves = [
            [
                'title' => 'Top Smartphones',
                'subtitle' => 'Genuine IMEI-verified devices with official GST invoice',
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

        $usedDevices = UsedDevice::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['in_stock', 'refurbished'])
            ->with('branch')
            ->latest('id')
            ->take(5)
            ->get();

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
        $product = Product::withoutGlobalScope('tenant')
            ->with(['brand', 'category', 'variants.stockBalances', 'stockBalances', 'reviews' => fn($q) => $q->latest()])
            ->findOrFail($id);

        $tenant = Tenant::with('company')->findOrFail($product->tenant_id);
        $company = $tenant->company;

        $categories = Category::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $branches = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        // Track Recently Viewed in Session
        $recent = collect(session('storefront_recent', []))
            ->reject(fn($pid) => (int) $pid === $product->id)
            ->prepend($product->id)
            ->take(8)
            ->values()
            ->all();
        session(['storefront_recent' => $recent]);

        // Frequently Bought Together (real complementary items from DB)
        $bundleCandidates = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->whereHas('category', fn($q) => $q->whereIn('slug', ['accessories', 'wearables']))
            ->with(['brand', 'category', 'stockBalances'])
            ->get()
            ->filter(fn($p) => $this->catalog->liveStock($p) > 0)
            ->take(2)
            ->values();

        // Related Products (same category or brand from DB)
        $relatedProducts = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where(function ($q) use ($product) {
                $q->where('category_id', $product->category_id)
                    ->orWhere('brand_id', $product->brand_id);
            })
            ->with(['brand', 'category', 'stockBalances', 'reviews'])
            ->orderByDesc('is_featured')
            ->take(5)
            ->get();

        $recentOtherIds = collect($recent)->reject(fn($pid) => (int) $pid === $product->id)->take(5)->all();
        $recentlyViewed = $recentOtherIds
            ? Product::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->whereIn('id', $recentOtherIds)
                ->with(['brand', 'category', 'stockBalances', 'reviews'])
                ->get()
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

        $matches = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn($b) => $b->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$q}%"));
            })
            ->with(['brand', 'category'])
            ->orderByDesc('is_featured')
            ->take(7)
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'brand' => $p->brand->name ?? '',
                'category' => $p->category->name ?? '',
                'price' => number_format((float) $p->selling_price, 0),
                'url' => route('shop.show', $p->id),
                'image' => $this->catalog->primaryImageFor($p),
            ]);

        return response()->json($matches);
    }

    public function cart()
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        $recommended = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['brand', 'category', 'stockBalances'])
            ->orderByDesc('is_featured')
            ->take(4)
            ->get();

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

        return back()->with('success', "{$product->name} added to your Cart.");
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
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $wishlistIds = session('storefront_wishlist', []);
        $products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereIn('id', $wishlistIds ?: [0])
            ->with(['brand', 'category', 'variants', 'stockBalances', 'reviews'])
            ->get();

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
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $branches = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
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

        $orderNumber = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
        $itemsPayload = collect($cartSummary['items'])->map(fn($item) => [
            'product_id' => $item['product']->id,
            'name' => $item['product']->name,
            'variant' => $item['variant']?->name,
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
            'line_total' => $item['line_total'],
            'image' => $item['image'],
        ])->all();

        $order = [
            'order_number' => $orderNumber,
            'placed_at' => now()->format('d M Y, h:i A'),
            'customer' => $data,
            'items' => $itemsPayload,
            'subtotal' => $cartSummary['subtotal'],
            'savings' => $cartSummary['savings'],
            'status' => 'Order Confirmed (Pending Store Verification)',
        ];

        $orders = collect(session('storefront_orders', []))->prepend($order)->take(10)->all();
        session([
            'storefront_orders' => $orders,
            'storefront_cart' => [],
        ]);

        return redirect()->route('shop.orders')->with('success', "Order {$orderNumber} placed successfully!");
    }

    public function orders()
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $orders = session('storefront_orders', []);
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

        return redirect()->route('shop.show', ['id' => $product->id, '#reviews'])->with('success', 'Thank you! Your review has been posted.');
    }

    public function usedPhones(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $branches = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();

        $query = UsedDevice::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['in_stock', 'refurbished'])
            ->with('branch');

        if ($request->filled('brand')) {
            $query->where('brand', 'like', '%' . trim($request->brand) . '%');
        }
        if ($request->filled('grading')) {
            $query->where('grading', $request->grading);
        }

        $devices = $query->latest('id')->get();
        $cartSummary = $this->catalog->hydrateCart(session('storefront_cart', []), $tenant->id);
        $wishlistIds = session('storefront_wishlist', []);
        $waPhone = $this->catalog->whatsappNumber($company);
        $catalog = $this->catalog;

        return view('storefront.used', compact('tenant', 'company', 'categories', 'branches', 'devices', 'cartSummary', 'wishlistIds', 'waPhone', 'catalog'));
    }

    public function showSellForm()
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $brands = Brand::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $branches = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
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
            'branch_id' => ['required', 'integer'],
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

        $branch = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->findOrFail($data['branch_id']);

        $customer = Customer::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => $data['customer_phone']],
            ['name' => $data['customer_name'], 'customer_type' => 'retail']
        );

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

        return redirect()->route('shop.sell')
            ->with('success', "Sell request #EX-{$exchange->id} submitted! Our evaluation team will verify your {$exchange->old_brand} {$exchange->old_model}.")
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
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $brands = Brand::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $branches = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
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
            'branch_id' => ['required', 'integer'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:100'],
            'issue_type' => ['required', 'string', 'max:80'],
            'reported_problem' => ['required', 'string', 'max:1000'],
            'imei' => ['nullable', 'string', 'max:25'],
            'service_mode' => ['required', 'in:walk_in_30min,pickup_request'],
            'warranty_status' => ['required', 'in:out_of_warranty,under_store_warranty,under_brand_warranty'],
        ]);

        $branch = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->findOrFail($data['branch_id']);

        $customer = Customer::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => $data['customer_phone']],
            ['name' => $data['customer_name'], 'customer_type' => 'retail']
        );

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

        return redirect()->route('shop.repair.track', ['job_number' => $job->job_number])
            ->with('success', "Repair booked! Your Ticket Number is {$job->job_number}.");
    }

    public function trackRepair(Request $request)
    {
        $tenant = $this->resolveTenant();
        if (!$tenant) {
            return redirect()->route('login');
        }

        $company = $tenant->company;
        $categories = Category::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('is_active', true)->get();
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
}
