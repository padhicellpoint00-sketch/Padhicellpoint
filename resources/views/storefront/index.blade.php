@php
    $storeName = $company->name ?? 'Padhi Cell Point';
@endphp
@include('storefront.partials.seo-head', [
    'seoTitle' => $storeName . ' — Buy Mobiles, Sell Old Phones & 30-Min Repair Center',
    'seoDescription' => "Shop genuine smartphones, Apple iPhones, Samsung Galaxy, OnePlus 5G, certified used mobiles, instant buyback quotes & express repair at {$storeName}.",
    'seoImage' => asset('images/featured-desert-dual.webp'),
    'seoJsonLd' => [
        '@context' => 'https://schema.org',
        '@type' => 'MobilePhoneStore',
        'name' => $storeName,
        'url' => route('shop.index'),
        'telephone' => $company->phone ?? '+91 98273 75875',
        'image' => asset('images/padhi-logo.webp'),
    ],
])
<body class="bg-white text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1">
        @if(!$hasActiveFilter)
            @php
                $topPhones = collect($categoryShelves[0]['items'] ?? [])
                    ->merge($products->take(6))
                    ->unique('id')
                    ->take(6);

                $slides3d = $topPhones->map(function ($p) use ($catalog) {
                    $stockQty = $catalog->liveStock($p);
                    return [
                        'title' => $p->name,
                        'brand' => $p->brand->name ?? 'Smartphone',
                        'price' => '₹' . number_format((float) $p->selling_price, 0),
                        'badge' => $stockQty > 0 ? 'In Stock' : 'New Arrival',
                        'image' => $catalog->primaryImageFor($p),
                        'url' => route('shop.show', $p->id),
                    ];
                })->values()->all();

                $showcaseDefaults = [
                    [
                        'title' => 'Apple iPhone Pro Flagships',
                        'brand' => 'Apple Store',
                        'price' => 'Genuine GST Bill',
                        'badge' => 'Featured',
                        'image' => asset('images/featured-desert-dual.webp'),
                        'url' => route('shop.index', ['brand' => 'apple']),
                    ],
                    [
                        'title' => 'Samsung & Android 5G',
                        'brand' => 'Samsung Galaxy',
                        'price' => 'No-Cost EMI',
                        'badge' => 'Top Rated',
                        'image' => asset('images/featured-iphone-3d.webp'),
                        'url' => route('shop.index', ['brand' => 'samsung']),
                    ],
                    [
                        'title' => 'OnePlus, Vivo, Oppo & More',
                        'brand' => 'All Android 5G',
                        'price' => 'Store Warranty',
                        'badge' => '28 Brands',
                        'image' => asset('images/oneplus-studio.webp'),
                        'url' => route('shop.index', ['category' => 'smartphones']),
                    ],
                ];

                foreach ($showcaseDefaults as $extra) {
                    if (count($slides3d) >= 4) {
                        break;
                    }
                    $slides3d[] = $extra;
                }
            @endphp

            <!-- Hero Promotional Banner with Coloured Liquid Background & 3D Liquid Glass Smartphone Slider -->
            <section class="amz-hero-banner text-white relative overflow-hidden">
                <!-- Soft Coloured Liquid Glow Orbs behind Hero & Slider -->
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div class="liquid-orb absolute -top-12 right-6 w-64 h-64 rounded-full bg-[#2864E8]/35 blur-3xl"></div>
                    <div class="liquid-orb absolute -bottom-16 right-1/4 w-72 h-72 rounded-full bg-[#38BDF8]/25 blur-3xl" style="animation-delay: -3.5s;"></div>
                    <div class="liquid-orb absolute top-1/3 -left-12 w-52 h-52 rounded-full bg-[#6366F1]/25 blur-3xl" style="animation-delay: -1.8s;"></div>
                </div>

                <div class="relative max-w-7xl mx-auto px-4 py-6 sm:py-10">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                        <!-- Left Promo Copy -->
                        <div class="lg:col-span-6 space-y-3.5 text-center lg:text-left">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-gray-200 backdrop-blur-md">
                                <span>Authorised Multi-Brand Electronics Store</span>
                            </div>

                            <h1 class="font-display font-extrabold text-3xl sm:text-5xl tracking-tight leading-[1.08] text-white">
                                Flagship Smartphones.<br>
                                <span class="text-[#93C5FD]">Guaranteed Genuine.</span>
                            </h1>

                            <p class="text-gray-300 text-xs sm:text-base max-w-lg mx-auto lg:mx-0">
                                Exclusive store offers on Apple iPhone, Samsung Galaxy &amp; all Android 5G phones with official GST invoice, trade-in bonus &amp; same-day service.
                            </p>

                            <!-- Trust Icons Row inside Hero -->
                            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 sm:gap-6 text-xs text-gray-200 pt-0.5">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-[#FFD814]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    100% Genuine
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-[#FFD814]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    Fast Delivery
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-[#FFD814]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Easy Returns
                                </span>
                            </div>

                            <div class="pt-1.5 flex flex-wrap items-center justify-center lg:justify-start gap-2.5">
                                <a href="#catalog" class="btn-amz-yellow inline-flex items-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-bold shadow-sm">
                                    <span>Shop Mobiles</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="{{ route('shop.sell') }}" class="btn-amz-orange inline-flex items-center gap-1.5 px-5 py-2.5 text-xs sm:text-sm font-bold shadow-sm">
                                    <span>Sell Old Phone</span>
                                </a>
                                <a href="{{ route('shop.repair') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full border border-white/30 bg-white/10 hover:bg-white/15 backdrop-blur-md text-white text-xs sm:text-sm font-semibold transition">
                                    <span>Book Repair</span>
                                </a>
                            </div>
                        </div>

                        <!-- Right / Below Buttons: Clean Normal Smartphone Slider inside Coloured Liquid Glass Stage -->
                        <div
                            class="lg:col-span-6 pt-1 lg:pt-0"
                            x-data='{
                                slides: @json($slides3d),
                                active: 0,
                                timer: null,
                                touchX: 0,
                                start() {
                                    if (this.slides.length <= 1) return;
                                    this.stop();
                                    this.timer = setInterval(() => this.next(), 3600);
                                },
                                stop() {
                                    if (this.timer) { clearInterval(this.timer); this.timer = null; }
                                },
                                next() {
                                    this.active = (this.active + 1) % this.slides.length;
                                },
                                prev() {
                                    this.active = (this.active - 1 + this.slides.length) % this.slides.length;
                                }
                            }'
                            x-init="start()"
                            @mouseenter="stop()"
                            @mouseleave="start()"
                            @touchstart.passive="stop(); touchX = $event.touches[0].clientX"
                            @touchend.passive="
                                const dx = $event.changedTouches[0].clientX - touchX;
                                if (dx < -35) next();
                                else if (dx > 35) prev();
                                start();
                            "
                        >
                            <!-- Coloured Liquid Glass Frame -->
                            <div class="liquid-glass-slide relative rounded-2xl p-3.5 sm:p-4 overflow-hidden">
                                <div class="flex items-center justify-between mb-3 relative z-10">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#38BDF8] animate-pulse"></span>
                                        <span class="font-display font-bold text-[11px] sm:text-xs uppercase tracking-wider text-blue-100">Featured Smartphones</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="prev()" aria-label="Previous phone" class="w-7 h-7 rounded-full bg-white/15 hover:bg-[#FFD814] hover:text-[#131921] border border-white/25 text-white flex items-center justify-center text-xs font-bold transition cursor-pointer">&lsaquo;</button>
                                        <button type="button" @click="next()" aria-label="Next phone" class="w-7 h-7 rounded-full bg-white/15 hover:bg-[#FFD814] hover:text-[#131921] border border-white/25 text-white flex items-center justify-center text-xs font-bold transition cursor-pointer">&rsaquo;</button>
                                    </div>
                                </div>

                                <!-- Clean Horizontal Track (Zero Overlapping Cards) -->
                                <div class="overflow-hidden rounded-xl relative z-10">
                                    <div
                                        class="flex transition-transform duration-500 ease-out"
                                        :style="`transform: translateX(-${active * 100}%)`"
                                    >
                                        <template x-for="(slide, idx) in slides" :key="idx">
                                            <a
                                                :href="slide.url"
                                                class="w-full shrink-0 bg-white/10 hover:bg-white/15 border border-white/20 rounded-xl p-3 sm:p-4 flex items-center gap-3.5 sm:gap-5 transition"
                                            >
                                                <div class="w-28 h-32 sm:w-36 sm:h-40 rounded-xl bg-white p-2 flex items-center justify-center shrink-0 shadow-sm">
                                                    <img
                                                        :src="slide.image"
                                                        :alt="slide.title"
                                                        :fetchpriority="idx === 0 ? 'high' : 'auto'"
                                                        decoding="async"
                                                        class="max-h-full w-auto object-contain"
                                                    >
                                                </div>

                                                <div class="min-w-0 flex-1 space-y-1.5 sm:space-y-2 text-left">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#93C5FD]" x-text="slide.brand"></span>
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FFD814] text-[#131921]" x-text="slide.badge"></span>
                                                    </div>

                                                    <h3 class="font-display font-bold text-sm sm:text-lg text-white leading-snug line-clamp-2" x-text="slide.title"></h3>

                                                    <div class="text-sm sm:text-base font-extrabold text-[#FFD814]" x-text="slide.price"></div>

                                                    <div class="pt-0.5">
                                                        <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-[#FFD814] text-[#131921] text-[11px] sm:text-xs font-bold shadow-xs">
                                                            View Details &rarr;
                                                        </span>
                                                    </div>
                                                </div>
                                            </a>
                                        </template>
                                    </div>
                                </div>

                                <!-- Dots -->
                                <div class="flex items-center justify-center gap-1.5 pt-3 relative z-10">
                                    <template x-for="(slide, idx) in slides" :key="'dot-' + idx">
                                        <button
                                            type="button"
                                            @click="active = idx"
                                            :class="active === idx ? 'w-6 bg-[#FFD814]' : 'w-1.5 bg-white/40'"
                                            class="h-1.5 rounded-full transition-all cursor-pointer"
                                            :aria-label="'Slide ' + (idx + 1)"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4 Horizontal Trust & Service Cards -->
            <section class="bg-[#F7F8F8] border-b border-gray-200 py-4">
                <div class="max-w-7xl mx-auto px-3 sm:px-4">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                        <div class="bg-white border border-gray-200 rounded-lg p-3 sm:p-4 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-[#F0F2F2] text-[#131921] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">100% Genuine Products</div>
                                <div class="text-[11px] text-[#565959] truncate">Brand sealed &amp; GST bill</div>
                            </div>
                        </div>

                        <div class="bg-white border border-gray-200 rounded-lg p-3 sm:p-4 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-[#F0F2F2] text-[#131921] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Free Delivery</div>
                                <div class="text-[11px] text-[#565959] truncate">On eligible orders in India</div>
                            </div>
                        </div>

                        <div class="bg-white border border-gray-200 rounded-lg p-3 sm:p-4 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-[#F0F2F2] text-[#131921] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Easy Returns</div>
                                <div class="text-[11px] text-[#565959] truncate">Within 7 days of delivery</div>
                            </div>
                        </div>

                        <div class="bg-white border border-gray-200 rounded-lg p-3 sm:p-4 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-[#F0F2F2] text-[#131921] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Customer Support</div>
                                <div class="text-[11px] text-[#565959] truncate">24&times;7 Store &amp; WhatsApp</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Shop by Category Quick Cards (Single Horizontal Line) -->
            <section class="py-4 border-b border-gray-200 bg-white">
                <div class="max-w-7xl mx-auto px-3 sm:px-4 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-base sm:text-lg text-[#0F1111]">Shop by Category</h2>
                        <span class="text-[11px] text-[#565959] lg:hidden">Swipe &rarr;</span>
                    </div>

                    <div class="flex items-stretch gap-2.5 overflow-x-auto scrollbar-none pb-1 lg:grid lg:grid-cols-7 lg:gap-3 lg:overflow-visible">
                        <a href="{{ route('shop.index', ['category' => 'smartphones']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/featured-desert-dual.webp') }}" alt="Smartphones" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Smartphones</span>
                        </a>

                        <a href="{{ route('shop.index', ['brand' => 'apple']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/hero-dual-phones.webp') }}" alt="Apple Products" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Apple Store</span>
                        </a>

                        <a href="{{ route('shop.index', ['brand' => 'samsung']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/featured-iphone-3d.webp') }}" alt="Samsung Smartphones" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Samsung</span>
                        </a>

                        <a href="{{ route('shop.index', ['brand' => 'oneplus']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/oneplus-studio.webp') }}" alt="OnePlus Smartphones" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">OnePlus 5G</span>
                        </a>

                        <a href="{{ route('shop.index', ['category' => 'wearables']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/smartwatch-studio.webp') }}" alt="Smart Watches" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Smart Watches</span>
                        </a>

                        <a href="{{ route('shop.index', ['category' => 'accessories']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/earbuds-3d.webp') }}" alt="Audio & Accessories" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Audio &amp; Gear</span>
                        </a>

                        <a href="{{ route('shop.index', ['category' => 'repairs']) }}" class="amz-card w-24 shrink-0 lg:w-auto p-2.5 text-center hover:border-[#007185] space-y-1.5">
                            <img src="{{ asset('images/charger-studio.webp') }}" alt="Chargers & Repairs" class="h-11 sm:h-12 mx-auto object-contain" loading="lazy" decoding="async">
                            <span class="text-[11px] font-semibold text-[#0F1111] block truncate">Spares &amp; Repairs</span>
                        </a>
                    </div>
                </div>
            </section>

            @if($recentlyViewed->count() > 0)
                <section class="bg-[#F7F8F8] py-4 border-b border-gray-200">
                    <div class="max-w-7xl mx-auto px-3 sm:px-4">
                        <div class="bg-white border border-gray-200 rounded-xl p-4 space-y-3">
                            <h2 class="font-display font-bold text-sm sm:text-base text-[#0F1111]">Recently Viewed Products</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                                @foreach($recentlyViewed as $prod)
                                    @include('storefront.partials.amz-product-card', ['prod' => $prod])
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        @endif

        <!-- Full Filterable & Sortable Store Catalog -->
        <section id="catalog" class="max-w-7xl mx-auto px-3 sm:px-4 py-6 sm:py-8 space-y-5">
            <!-- Filter & Sort Bar -->
            <div class="bg-[#F7F8F8] border border-gray-200 rounded-xl p-3.5 sm:p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-base sm:text-lg text-[#0F1111]">
                            @if(request('search'))
                                Search results for "{{ request('search') }}"
                            @elseif(request('brand'))
                                {{ ucfirst(request('brand')) }} Storefront
                            @elseif(request('category'))
                                {{ ucfirst(request('category')) }} Catalog
                            @elseif(request('deals'))
                                Today's Store Deals
                            @else
                                All Verified Products
                            @endif
                        </h2>
                        <p class="text-xs text-[#565959]">
                            Showing <strong class="text-[#0F1111]">{{ $products->total() }}</strong> real in-store products &bull; Inclusive of GST
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if($hasActiveFilter)
                            <a href="{{ route('shop.index') }}" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-[#CC0C39]">
                                Clear Filters
                            </a>
                        @endif

                        <!-- Price / Sort Dropdown -->
                        <form method="GET" action="{{ route('shop.index') }}" class="inline-flex items-center gap-1.5">
                            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                            @if(request('brand')) <input type="hidden" name="brand" value="{{ request('brand') }}"> @endif
                            @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                            @if(request('deals')) <input type="hidden" name="deals" value="1"> @endif
                            @if(request('bestsellers')) <input type="hidden" name="bestsellers" value="1"> @endif
                            <label for="sort-select" class="text-xs text-[#565959] font-medium">Sort by:</label>
                            <select id="sort-select" name="sort" onchange="this.form.submit()" class="text-xs font-semibold bg-white border border-gray-300 rounded-lg px-2.5 py-1.5 text-[#0F1111] focus:outline-none focus:border-[#007185]">
                                <option value="featured" @selected($sort === 'featured')>Featured</option>
                                <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                                <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                                <option value="discount" @selected($sort === 'discount')>Biggest Discount</option>
                                <option value="newest" @selected($sort === 'newest')>Newest Arrivals</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Brand Chips -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none">
                    <a href="{{ route('shop.index', array_filter(['category' => request('category'), 'search' => request('search'), 'sort' => $sort !== 'featured' ? $sort : null])) }}" class="px-3 py-1 rounded-full text-xs font-semibold shrink-0 border {{ !request('brand') ? 'bg-[#131921] text-white border-[#131921]' : 'bg-white text-[#0F1111] border-gray-300 hover:bg-gray-50' }}">
                        All Brands
                    </a>
                    @foreach($brands as $brand)
                        <a href="{{ route('shop.index', array_filter(['brand' => $brand->slug, 'category' => request('category'), 'search' => request('search'), 'sort' => $sort !== 'featured' ? $sort : null])) }}" class="px-3 py-1 rounded-full text-xs font-semibold shrink-0 border {{ request('brand') === $brand->slug ? 'bg-[#232F3E] text-[#FFD814] border-[#232F3E]' : 'bg-white text-[#0F1111] border-gray-300 hover:bg-gray-50' }}">
                            {{ $brand->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Two-Column Mobile / Four-Column Desktop Product Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @forelse($products as $prod)
                    @include('storefront.partials.amz-product-card', ['prod' => $prod])
                @empty
                    <div class="col-span-full bg-white border border-gray-200 rounded-xl p-10 text-center space-y-3">
                        <h3 class="text-base font-bold text-[#0F1111]">No matching products found</h3>
                        <p class="text-xs text-[#565959]">Try another search term, brand, or clear active filters.</p>
                        <a href="{{ route('shop.index') }}" class="btn-amz-yellow inline-block px-5 py-2 text-xs font-bold">
                            View All Products
                        </a>
                    </div>
                @endforelse
            </div>

            @if($products->hasPages())
                <div class="pt-4 flex justify-center">
                    {{ $products->links() }}
                </div>
            @endif
        </section>

        <!-- Online Repair Center, Sell Old Phone & Store Branches -->
        <section id="repairs" class="bg-[#F7F8F8] border-t border-gray-200 py-8">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 space-y-6">

                <!-- Certified Pre-Owned / Used Smartphones (from real used_devices DB) -->
                @if(isset($usedDevices) && $usedDevices->count() > 0)
                    <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 space-y-4">
                        <div class="flex items-baseline justify-between gap-3">
                            <div>
                                <h2 class="font-display font-bold text-base sm:text-xl text-[#0F1111]">Certified Used &amp; Refurbished Mobiles</h2>
                                <p class="text-[11px] sm:text-xs text-[#565959]">Quality-tested pre-owned smartphones with store warranty</p>
                            </div>
                            <a href="{{ route('shop.used') }}" class="text-xs font-semibold text-[#007185] hover:underline whitespace-nowrap shrink-0">
                                View all &rsaquo;
                            </a>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                            @foreach($usedDevices as $used)
                                <div class="amz-card p-3 flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between gap-1 mb-2">
                                            <span class="text-[10px] font-bold uppercase text-[#007185] truncate">{{ $used->brand }}</span>
                                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-[#007600] border border-emerald-200">{{ str_replace('_', ' ', $used->grading) }}</span>
                                        </div>
                                        <div class="h-32 flex items-center justify-center bg-white rounded p-2 mb-2">
                                            <img src="{{ $catalog->imageForUsedDevice($used) }}" alt="{{ $used->brand }} {{ $used->model }}" class="max-h-full w-auto object-contain" loading="lazy">
                                        </div>
                                        <h3 class="text-xs sm:text-sm font-semibold text-[#0F1111] line-clamp-2">{{ $used->brand }} {{ $used->model }}</h3>
                                        <div class="text-base font-bold text-[#0F1111] mt-1">₹{{ number_format($used->expected_selling_price, 0) }}</div>
                                        <div class="text-[11px] text-[#565959]">{{ $used->branch->name ?? 'Store Stock' }}</div>
                                    </div>
                                    <div class="pt-3">
                                        <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode("Hello, I want to buy the Certified Used {$used->brand} {$used->model} (Price: Rs " . number_format($used->expected_selling_price, 0) . ").") }}" target="_blank" rel="noopener" class="btn-amz-yellow block w-full py-1.5 text-xs font-bold text-center">
                                            Reserve / Buy
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Online Repair Center (Interactive Visual Repair Tabs + Live Tracker) -->
                <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-6 space-y-5" x-data="{ activeRepair: 'display' }">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-200 pb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Certified Mobile Repair Lab</span>
                            <h2 class="font-display font-bold text-lg sm:text-2xl text-[#0F1111] mt-0.5">
                                Broken Screen or Battery Issue? Book Repair Online
                            </h2>
                            <p class="text-xs text-[#565959] mt-1">
                                Tap any issue below to preview service details, pricing &amp; turnaround time, or track your existing repair ticket.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="{{ route('shop.repair') }}" class="btn-amz-yellow px-5 py-2 text-xs sm:text-sm font-bold">
                                Book Mobile Repair Online
                            </a>
                            <a href="{{ route('shop.repair.track') }}" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-[#F0F2F2] hover:bg-gray-200 text-[#0F1111] text-xs sm:text-sm font-semibold">
                                Track Repair Ticket
                            </a>
                        </div>
                    </div>

                    <!-- 4 Visual Thumbnail Tabs -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3" role="tablist" aria-label="Repair Service Categories">
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeRepair === 'display'"
                            @click="activeRepair = 'display'"
                            :class="activeRepair === 'display'
                                ? 'border-[#007185] bg-[#F0F8FA] ring-1 ring-[#007185]'
                                : 'border-gray-200 bg-[#F7F8F8] hover:bg-white hover:border-gray-300'"
                            class="border rounded-xl p-2.5 sm:p-3 text-left flex items-center gap-2.5 transition cursor-pointer"
                        >
                            <img src="{{ asset('images/repair-display.webp') }}" alt="Display &amp; Glass Repair" class="w-12 h-12 sm:w-14 sm:h-14 rounded-lg bg-white border border-gray-200 object-contain p-1 shrink-0" loading="lazy" decoding="async">
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Screen &amp; Glass</div>
                                <div class="text-[11px] font-bold text-[#007185]">From ₹1,499</div>
                                <div class="text-[10px] text-[#565959] truncate">90-Day Warranty</div>
                            </div>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeRepair === 'battery'"
                            @click="activeRepair = 'battery'"
                            :class="activeRepair === 'battery'
                                ? 'border-[#007185] bg-[#F0F8FA] ring-1 ring-[#007185]'
                                : 'border-gray-200 bg-[#F7F8F8] hover:bg-white hover:border-gray-300'"
                            class="border rounded-xl p-2.5 sm:p-3 text-left flex items-center gap-2.5 transition cursor-pointer"
                        >
                            <img src="{{ asset('images/repair-battery.webp') }}" alt="Battery Replacement" class="w-12 h-12 sm:w-14 sm:h-14 rounded-lg bg-white border border-gray-200 object-contain p-1 shrink-0" loading="lazy" decoding="async">
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Battery Issue</div>
                                <div class="text-[11px] font-bold text-[#007600]">From ₹999</div>
                                <div class="text-[10px] text-[#565959] truncate">30-Min Express</div>
                            </div>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeRepair === 'charging'"
                            @click="activeRepair = 'charging'"
                            :class="activeRepair === 'charging'
                                ? 'border-[#007185] bg-[#F0F8FA] ring-1 ring-[#007185]'
                                : 'border-gray-200 bg-[#F7F8F8] hover:bg-white hover:border-gray-300'"
                            class="border rounded-xl p-2.5 sm:p-3 text-left flex items-center gap-2.5 transition cursor-pointer"
                        >
                            <img src="{{ asset('images/repair-charging.webp') }}" alt="Charging Port &amp; Mic" class="w-12 h-12 sm:w-14 sm:h-14 rounded-lg bg-white border border-gray-200 object-contain p-1 shrink-0" loading="lazy" decoding="async">
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Charging &amp; Mic</div>
                                <div class="text-[11px] font-bold text-[#B12704]">From ₹699</div>
                                <div class="text-[10px] text-[#565959] truncate">Same-Day Ready</div>
                            </div>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeRepair === 'ic'"
                            @click="activeRepair = 'ic'"
                            :class="activeRepair === 'ic'
                                ? 'border-[#007185] bg-[#F0F8FA] ring-1 ring-[#007185]'
                                : 'border-gray-200 bg-[#F7F8F8] hover:bg-white hover:border-gray-300'"
                            class="border rounded-xl p-2.5 sm:p-3 text-left flex items-center gap-2.5 transition cursor-pointer"
                        >
                            <img src="{{ asset('images/repair-ic.webp') }}" alt="Water &amp; IC Repair" class="w-12 h-12 sm:w-14 sm:h-14 rounded-lg bg-white border border-gray-200 object-contain p-1 shrink-0" loading="lazy" decoding="async">
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-[#0F1111] truncate">Water &amp; IC</div>
                                <div class="text-[11px] font-bold text-[#007185]">Free Checkup</div>
                                <div class="text-[10px] text-[#565959] truncate">Data Recovery</div>
                            </div>
                        </button>
                    </div>

                    <!-- Interactive Visual Tab Detail Panels -->
                    <div class="border border-gray-200 rounded-xl bg-[#F7F8F8] p-4 sm:p-5">
                        <!-- Panel 1: Display & Glass -->
                        <div x-show="activeRepair === 'display'" class="grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6 items-center" role="tabpanel">
                            <div class="md:col-span-5 bg-white border border-gray-200 rounded-xl p-3 flex items-center justify-center h-44 sm:h-52">
                                <img src="{{ asset('images/repair-display.webp') }}" alt="Display &amp; Glass Repair" class="max-h-full w-auto object-contain" loading="lazy" decoding="async">
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-[#007185] text-[10px] font-bold uppercase">Most Booked</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#007600] text-[10px] font-bold">90-Day Replacement Warranty</span>
                                </div>
                                <h3 class="font-display font-bold text-base sm:text-xl text-[#0F1111]">Display &amp; Cracked Glass Repair</h3>
                                <p class="text-xs sm:text-sm text-[#565959]">Original OLED, AMOLED &amp; LCD screen replacements for Apple iPhone, Samsung Galaxy, OnePlus, Xiaomi, Vivo, Oppo &amp; all Android smartphones.</p>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Starting Price</span>
                                        <strong class="text-[#0F1111]">From ₹1,499</strong>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Repair Time</span>
                                        <strong class="text-[#007600]">30 – 45 Minutes</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <a href="{{ route('shop.repair', ['issue' => 'Display & Glass Repair']) }}" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                                        Book Screen Repair &rarr;
                                    </a>
                                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hello Padhi Cell Point, I need a Display / Broken Screen repair quote for my phone.') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-white hover:bg-gray-100 text-[#0F1111] text-xs font-semibold">
                                        Get Quote on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Battery Replacement -->
                        <div x-show="activeRepair === 'battery'" x-cloak class="grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6 items-center" role="tabpanel">
                            <div class="md:col-span-5 bg-white border border-gray-200 rounded-xl p-3 flex items-center justify-center h-44 sm:h-52">
                                <img src="{{ asset('images/repair-battery.webp') }}" alt="Battery Replacement" class="max-h-full w-auto object-contain" loading="lazy" decoding="async">
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#007600] text-[10px] font-bold uppercase">30-Min Express</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-[#007185] text-[10px] font-bold">100% Battery Health</span>
                                </div>
                                <h3 class="font-display font-bold text-base sm:text-xl text-[#0F1111]">Battery Replacement &amp; Fast Drain Fix</h3>
                                <p class="text-xs sm:text-sm text-[#565959]">High-density genuine OEM batteries for fast draining, swollen battery, or overheating phones — zero data loss, same-hour pickup.</p>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Starting Price</span>
                                        <strong class="text-[#0F1111]">From ₹999</strong>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Repair Time</span>
                                        <strong class="text-[#007600]">30 Minutes</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <a href="{{ route('shop.repair', ['issue' => 'Battery Health Restoration']) }}" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                                        Book Battery Repair &rarr;
                                    </a>
                                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hello Padhi Cell Point, I want to replace my phone battery.') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-white hover:bg-gray-100 text-[#0F1111] text-xs font-semibold">
                                        Get Quote on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 3: Charging Port & Mic -->
                        <div x-show="activeRepair === 'charging'" x-cloak class="grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6 items-center" role="tabpanel">
                            <div class="md:col-span-5 bg-white border border-gray-200 rounded-xl p-3 flex items-center justify-center h-44 sm:h-52">
                                <img src="{{ asset('images/repair-charging.webp') }}" alt="Charging Port &amp; Mic Repair" class="max-h-full w-auto object-contain" loading="lazy" decoding="async">
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-[#B12704] text-[10px] font-bold uppercase">Budget Express Fix</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#007600] text-[10px] font-bold">Fast Charging Verified</span>
                                </div>
                                <h3 class="font-display font-bold text-base sm:text-xl text-[#0F1111]">Charging Port, Mic &amp; Speaker Fix</h3>
                                <p class="text-xs sm:text-sm text-[#565959]">Loose Type-C or Lightning charging jack, slow charging fault, low call volume, or mic clarity restored cleanly on the same day.</p>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Starting Price</span>
                                        <strong class="text-[#0F1111]">From ₹699</strong>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Repair Time</span>
                                        <strong class="text-[#007600]">Same-Day Service</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <a href="{{ route('shop.repair', ['issue' => 'Charging Port & Mic']) }}" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                                        Book Charging Repair &rarr;
                                    </a>
                                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hello Padhi Cell Point, my phone has a charging port / mic issue.') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-white hover:bg-gray-100 text-[#0F1111] text-xs font-semibold">
                                        Get Quote on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 4: Water Damage & IC -->
                        <div x-show="activeRepair === 'ic'" x-cloak class="grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6 items-center" role="tabpanel">
                            <div class="md:col-span-5 bg-white border border-gray-200 rounded-xl p-3 flex items-center justify-center h-44 sm:h-52">
                                <img src="{{ asset('images/repair-ic.webp') }}" alt="Water Damage &amp; IC Repair" class="max-h-full w-auto object-contain" loading="lazy" decoding="async">
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-[#007185] text-[10px] font-bold uppercase">Chip-Level Lab</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#007600] text-[10px] font-bold">Free Initial Checkup</span>
                                </div>
                                <h3 class="font-display font-bold text-base sm:text-xl text-[#0F1111]">Water Damage, Motherboard &amp; IC Repair</h3>
                                <p class="text-xs sm:text-sm text-[#565959]">Dead phone diagnostics, ultrasonic water-damage cleaning, power IC / network IC micro-soldering, and safe photo/data recovery.</p>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Inspection Fee</span>
                                        <strong class="text-[#007185]">Free Diagnostic</strong>
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-lg px-3 py-2">
                                        <span class="text-[10px] text-[#565959] block">Approval First</span>
                                        <strong class="text-[#0F1111]">Quote Before Repair</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <a href="{{ route('shop.repair', ['issue' => 'Water Damage & IC Repair']) }}" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                                        Book Free Diagnostic &rarr;
                                    </a>
                                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hello Padhi Cell Point, I need a motherboard / water damage diagnostic check.') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-white hover:bg-gray-100 text-[#0F1111] text-xs font-semibold">
                                        Get Quote on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inline Quick Ticket Tracker -->
                    <form method="GET" action="{{ route('shop.repair.track') }}" class="bg-[#F0F2F2] rounded-xl p-3.5 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <span class="text-xs font-bold text-[#0F1111] shrink-0">Already submitted a phone for repair?</span>
                        <input type="text" name="job_number" placeholder="Enter Ticket # (e.g. REP-20261227-001)" class="flex-1 px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        <button type="submit" class="btn-amz-yellow px-4 py-1.5 text-xs font-bold shrink-0 cursor-pointer">
                            Check Repair Status
                        </button>
                    </form>
                </div>

                <!-- Sell / Exchange Old Phone Online Banner -->
                <div id="exchange" class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
                    <div class="md:col-span-8 space-y-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Sell Old Phone &amp; Exchange</span>
                        <h2 class="font-display font-bold text-lg sm:text-xl text-[#0F1111]">
                            Sell Your Old Smartphone Online &mdash; Get Up to ₹15,000 Exchange Bonus
                        </h2>
                        <p class="text-xs text-[#565959] leading-relaxed">
                            Select your brand, model &amp; condition online to get an instant valuation estimate and submit your sell request directly to our store evaluation desk.
                        </p>
                    </div>
                    <div class="md:col-span-4 flex flex-wrap md:justify-end gap-2.5">
                        <a href="{{ route('shop.sell') }}" class="btn-amz-orange px-5 py-2.5 text-xs sm:text-sm font-bold">
                            Sell Old Phone Online &rarr;
                        </a>
                    </div>
                </div>

                <!-- Physical Storefronts -->
                <div id="branches" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($branches as $branch)
                        @php
                            $bPhone = preg_replace('/[^0-9]/', '', $branch->phone ?: ($company->phone ?? '9827375875'));
                            $bWa = str_starts_with($bPhone, '91') ? $bPhone : '91'.$bPhone;
                        @endphp
                        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#007185]">Branch: {{ $branch->code }}</span>
                                    <span class="text-[11px] font-semibold text-[#007600]">Open till 9:30 PM</span>
                                </div>
                                <h3 class="font-bold text-sm sm:text-base text-[#0F1111]">{{ $branch->name }}</h3>
                                <p class="text-xs text-[#565959] mt-1">{{ $branch->address }}, {{ $branch->city }}</p>
                                <p class="text-xs font-semibold text-[#0F1111] mt-1">{{ $branch->phone ?: ($company->phone ?? '+91 98273 75875') }}</p>
                            </div>
                            <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                                <span class="text-[#565959]">Sales, Pickup &amp; Service</span>
                                <a href="https://wa.me/{{ $bWa }}?text=Hello%20{{ urlencode($branch->name) }},%20I%20am%20visiting%20your%20store." target="_blank" rel="noopener" class="font-bold text-[#007185] hover:underline">
                                    WhatsApp Store &rarr;
                                </a>
                            </div>
                        </div>
                    @empty
                        @php
                            $cPhone = preg_replace('/[^0-9]/', '', $company->phone ?? '9827375875');
                            $cWa = str_starts_with($cPhone, '91') ? $cPhone : '91'.$cPhone;
                        @endphp
                        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3 md:col-span-2">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#007185]">Official Store</span>
                                    <span class="text-[11px] font-semibold text-[#007600]">Online Orders &amp; Service Active</span>
                                </div>
                                <h3 class="font-bold text-sm sm:text-base text-[#0F1111]">{{ $company->name ?? 'Padhi Cell Point' }}</h3>
                                <p class="text-xs font-semibold text-[#0F1111] mt-1">{{ $company->phone ?? '+91 98273 75875' }}</p>
                            </div>
                            <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                                <span class="text-[#565959]">Sales, Pickup &amp; Service</span>
                                <a href="https://wa.me/{{ $cWa }}?text=Hello%20{{ urlencode($company->name ?? 'Padhi Cell Point') }},%20I%20need%20help%20with%20an%20order%20or%20repair." target="_blank" rel="noopener" class="font-bold text-[#007185] hover:underline">
                                    WhatsApp Store &rarr;
                                </a>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
