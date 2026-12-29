@php
    $seoProdImage = $catalog->primaryImageFor($product);
    $seoProdDesc = ($product->brand->name ?? '') . ' ' . $product->name . ' at Rs ' . number_format((float) $product->selling_price, 0) . ' on ' . ($company->name ?? 'Padhi Cell Point') . ' — GST Invoice & Store Warranty.';
@endphp
@include('storefront.partials.seo-head', [
    'seoTitle' => $product->name . ' — ' . ($company->name ?? 'Padhi Cell Point'),
    'seoDescription' => trim($seoProdDesc),
    'seoImage' => $seoProdImage,
    'ogType' => 'product',
    'seoJsonLd' => [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => $seoProdImage,
        'description' => trim($seoProdDesc),
        'brand' => ['@type' => 'Brand', 'name' => $product->brand->name ?? 'Smartphone'],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'INR',
            'price' => (float) $product->selling_price,
            'availability' => $catalog->liveStock($product) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ],
    ],
])
<body class="bg-white text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    @php
        $variantsPayload = $product->variants->map(function ($v) use ($catalog, $product) {
            $price = $catalog->effectivePrice($product, $v);
            $mrp = $catalog->effectiveMrp($product, $v);
            return [
                'id' => $v->id,
                'name' => $v->name,
                'ram' => $v->ram,
                'storage' => $v->storage,
                'color' => $v->color,
                'price' => $price,
                'mrp' => $mrp,
                'stock' => $catalog->liveStock($product, $v->id),
            ];
        })->values();

        $basePrice = $catalog->effectivePrice($product);
        $baseMrp = $catalog->effectiveMrp($product);
        $inWish = in_array($product->id, $wishlistIds ?? [], true);
    @endphp

    <main
        class="flex-1 max-w-7xl mx-auto w-full px-3 sm:px-4 py-4 sm:py-6 space-y-8"
        x-data="{
            images: @js($gallery),
            activeImg: 0,
            zoomed: false,
            zoomX: 50,
            zoomY: 50,
            variants: @js($variantsPayload),
            selectedVariantId: {{ $variantsPayload->first()['id'] ?? 'null' }},
            qty: 1,
            basePrice: {{ $basePrice }},
            baseMrp: {{ $baseMrp }},
            baseStock: {{ $liveStock }},
            isService: {{ $product->type === 'service' ? 'true' : 'false' }},
            get currentVariant() {
                return this.variants.find(v => v.id === this.selectedVariantId) || null;
            },
            get activePrice() {
                return this.currentVariant ? this.currentVariant.price : this.basePrice;
            },
            get activeMrp() {
                return this.currentVariant ? this.currentVariant.mrp : this.baseMrp;
            },
            get activeStock() {
                return this.currentVariant ? this.currentVariant.stock : this.baseStock;
            },
            get discountPct() {
                if (this.activeMrp <= this.activePrice) return 0;
                return Math.round(((this.activeMrp - this.activePrice) / this.activeMrp) * 100);
            },
            get emiMonthly() {
                return Math.max(1, Math.round(this.activePrice / 12));
            },
            formatRs(val) {
                return Number(val).toLocaleString('en-IN', { maximumFractionDigits: 0 });
            },
            moveZoom(e) {
                const r = e.currentTarget.getBoundingClientRect();
                this.zoomX = Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100));
                this.zoomY = Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100));
            }
        }"
    >
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 text-xs text-[#565959] flex-wrap">
            <a href="{{ route('shop.index') }}" class="hover:text-[#C7511F] hover:underline">Home</a>
            <span>&rsaquo;</span>
            @if($product->category)
                <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="hover:text-[#C7511F] hover:underline">{{ $product->category->name }}</a>
                <span>&rsaquo;</span>
            @endif
            @if($product->brand)
                <a href="{{ route('shop.index', ['brand' => $product->brand->slug]) }}" class="hover:text-[#C7511F] hover:underline">{{ $product->brand->name }}</a>
                <span>&rsaquo;</span>
            @endif
            <span class="text-[#0F1111] font-medium truncate max-w-[220px] sm:max-w-none">{{ $product->name }}</span>
        </nav>

        <!-- Amazon 3-Column Product Detail Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- LEFT: Thumbnails + Main Image with Interactive Zoom -->
            <div class="lg:col-span-5 flex flex-col-reverse sm:flex-row gap-3 lg:sticky lg:top-28">
                <!-- Thumbnails -->
                <div class="flex sm:flex-col gap-2 overflow-x-auto sm:overflow-visible scrollbar-none shrink-0">
                    <template x-for="(img, idx) in images" :key="idx">
                        <button
                            type="button"
                            @click="activeImg = idx; zoomed = false"
                            @mouseenter="activeImg = idx"
                            class="w-14 h-14 sm:w-16 sm:h-16 rounded-lg border p-1 bg-white flex items-center justify-center shrink-0 transition"
                            :class="activeImg === idx ? 'border-[#007185] ring-2 ring-[#007185]/30' : 'border-gray-300 hover:border-gray-400'"
                        >
                            <img :src="img.url" :alt="img.label" class="max-h-full max-w-full object-contain">
                        </button>
                    </template>
                </div>

                <!-- Main Image + Zoom -->
                <div class="flex-1 space-y-2">
                    <div
                        class="zoom-stage bg-white border border-gray-200 rounded-xl p-4 sm:p-6 flex items-center justify-center h-[300px] sm:h-[420px] cursor-zoom-in select-none"
                        @mousemove="zoomed = true; moveZoom($event)"
                        @mouseleave="zoomed = false"
                        @click="zoomed = !zoomed"
                    >
                        <img
                            :src="images[activeImg]?.url"
                            :alt="images[activeImg]?.label || '{{ $product->name }}'"
                            class="max-h-full max-w-full object-contain"
                            :style="zoomed ? `transform: scale(1.85); transform-origin: ${zoomX}% ${zoomY}%;` : 'transform: scale(1);'"
                        >
                    </div>
                    <p class="text-[11px] text-[#565959] text-center flex items-center justify-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/></svg>
                        <span>Hover or tap image to zoom</span>
                    </p>
                </div>
            </div>

            <!-- CENTER: Brand, Title, Ratings, Price, EMI, Offers, Variants & Specifications -->
            <div class="lg:col-span-4 space-y-4">
                <div class="border-b border-gray-200 pb-3 space-y-1.5">
                    @if($product->brand)
                        <a href="{{ route('shop.index', ['brand' => $product->brand->slug]) }}" class="text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline">
                            Visit the {{ $product->brand->name }} Store
                        </a>
                    @endif
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111] leading-snug">
                        {{ $product->name }}
                    </h1>

                    <!-- Rating & Reviews Anchor -->
                    <div class="flex items-center gap-2 text-xs pt-0.5 flex-wrap">
                        @if($reviewCount > 0)
                            <div class="flex items-center gap-1">
                                <span class="font-bold text-[#0F1111]">{{ number_format($avgRating, 1) }}</span>
                                <span class="text-[#FFA41C]">
                                    @for($i = 1; $i <= 5; $i++)
                                        {{ $i <= round($avgRating) ? '★' : '☆' }}
                                    @endfor
                                </span>
                            </div>
                            <a href="#reviews" class="text-[#007185] hover:underline">{{ $reviewCount }} customer {{ $reviewCount === 1 ? 'review' : 'reviews' }}</a>
                        @else
                            <a href="#reviews" class="text-[#007185] hover:underline">Be the first to review this product</a>
                        @endif
                        <span class="text-gray-300">|</span>
                        <span class="text-[#565959] font-mono">SKU: {{ $product->sku }}</span>
                    </div>
                </div>

                <!-- Price, MRP, GST & EMI -->
                <div class="border-b border-gray-200 pb-4 space-y-1.5">
                    <div class="flex items-baseline gap-2.5 flex-wrap">
                        <template x-if="discountPct > 0">
                            <span class="text-xl sm:text-2xl font-light text-[#CC0C39]" x-text="`-${discountPct}%`"></span>
                        </template>
                        <div class="text-2xl sm:text-3xl font-bold text-[#0F1111]">
                            <span class="text-sm align-top font-normal">₹</span><span x-text="formatRs(activePrice)"></span>
                        </div>
                    </div>

                    <template x-if="activeMrp > activePrice">
                        <div class="text-xs text-[#565959]">
                            M.R.P.: <span class="line-through">₹<span x-text="formatRs(activeMrp)"></span></span>
                        </div>
                    </template>

                    <div class="text-xs text-[#0F1111]">
                        Inclusive of all taxes (GST {{ $product->gst_rate }}% &bull; HSN {{ $product->hsn_code ?? '85171300' }})
                    </div>
                    <div class="text-xs text-[#0F1111]">
                        <strong>EMI</strong> starts at ₹<span x-text="formatRs(emiMonthly)"></span>/month. No-Cost EMI available at store.
                    </div>
                </div>

                <!-- Available Bank & Store Offers -->
                <div class="border-b border-gray-200 pb-4 space-y-2">
                    <div class="text-xs font-bold text-[#0F1111]">Available Offers</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="border border-gray-200 rounded-lg p-2.5 bg-white">
                            <div class="text-[11px] font-bold text-[#0F1111]">Bank Offer</div>
                            <p class="text-[11px] text-[#565959] mt-0.5 leading-snug">Instant discount on HDFC, ICICI &amp; SBI Cards in-store</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-2.5 bg-white">
                            <div class="text-[11px] font-bold text-[#0F1111]">No Cost EMI</div>
                            <p class="text-[11px] text-[#565959] mt-0.5 leading-snug">Up to 12 months Bajaj Finserv &amp; Credit Card EMI</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-2.5 bg-white">
                            <div class="text-[11px] font-bold text-[#0F1111]">GST Invoice</div>
                            <p class="text-[11px] text-[#565959] mt-0.5 leading-snug">Save up to 18% GST input credit for business buyers</p>
                        </div>
                    </div>
                </div>

                <!-- Colour & Storage Selection (Connected to real ProductVariants) -->
                @if($product->variants->count() > 0)
                    <div class="border-b border-gray-200 pb-4 space-y-2.5">
                        <div class="text-xs text-[#565959]">
                            Selected Option:
                            <strong class="text-[#0F1111]" x-text="currentVariant ? currentVariant.name : ''"></strong>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <template x-for="v in variants" :key="v.id">
                                <button
                                    type="button"
                                    @click="selectedVariantId = v.id; qty = 1"
                                    class="text-left p-2.5 rounded-lg border transition"
                                    :class="selectedVariantId === v.id ? 'border-[#007185] bg-[#F7FEFF] ring-1 ring-[#007185]' : 'border-gray-300 bg-white hover:border-gray-400'"
                                >
                                    <div class="text-xs font-bold text-[#0F1111]" x-text="v.name"></div>
                                    <div class="flex items-center justify-between text-[11px] mt-0.5">
                                        <span class="font-semibold text-[#B12704]" x-text="`₹${formatRs(v.price)}`"></span>
                                        <span class="text-[#565959]" x-text="[v.ram, v.storage].filter(Boolean).join(' / ')"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                @endif

                <!-- Product Specifications Table (Real DB fields) -->
                <div class="space-y-2">
                    <h2 class="text-sm font-bold text-[#0F1111]">Product Specifications</h2>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                        @if($product->processor)
                            <dt class="text-[#565959]">Processor</dt>
                            <dd class="font-medium text-[#0F1111]">{{ $product->processor }}</dd>
                        @endif
                        @if($product->display_size)
                            <dt class="text-[#565959]">Display</dt>
                            <dd class="font-medium text-[#0F1111]">{{ $product->display_size }}</dd>
                        @endif
                        @if($product->battery)
                            <dt class="text-[#565959]">Battery</dt>
                            <dd class="font-medium text-[#0F1111]">{{ $product->battery }}</dd>
                        @endif
                        @if($product->os)
                            <dt class="text-[#565959]">Operating System</dt>
                            <dd class="font-medium text-[#0F1111]">{{ $product->os }}</dd>
                        @endif
                        @if($product->network)
                            <dt class="text-[#565959]">Network</dt>
                            <dd class="font-medium text-[#0F1111]">{{ $product->network }}</dd>
                        @endif
                        <dt class="text-[#565959]">Warranty</dt>
                        <dd class="font-medium text-[#0F1111]">{{ $product->warranty_months ?? 12 }} Months Brand Warranty</dd>
                    </dl>

                    @if($product->description)
                        <p class="text-xs text-[#0F1111] leading-relaxed pt-2 border-t border-gray-100">
                            {{ $product->description }}
                        </p>
                    @endif
                </div>
            </div>

            <!-- RIGHT: Amazon Buy Box (Stock, Qty, Yellow Add to Cart, Orange Buy Now, Delivery, Seller, Wishlist) -->
            <div class="lg:col-span-3">
                <div class="border border-[#D5D9D9] rounded-xl p-4 sm:p-5 bg-white space-y-3.5 lg:sticky lg:top-28">
                    <div class="text-xl sm:text-2xl font-bold text-[#0F1111]">
                        <span class="text-xs align-top font-normal">₹</span><span x-text="formatRs(activePrice)"></span>
                    </div>

                    <div class="text-xs text-[#0F1111] space-y-1">
                        <div><span class="text-[#007185] font-semibold">FREE delivery</span> across India or pickup today at our Mumbai stores.</div>
                    </div>

                    <!-- Live Stock Availability -->
                    <div class="text-sm font-bold">
                        <template x-if="isService">
                            <span class="text-[#007600]">Service Available (30-Min In-Store)</span>
                        </template>
                        <template x-if="!isService && activeStock > 0">
                            <span class="text-[#007600]" x-text="`In Stock (${activeStock} available)`"></span>
                        </template>
                        <template x-if="!isService && activeStock <= 0">
                            <span class="text-[#CC0C39]">Currently Out of Stock</span>
                        </template>
                    </div>

                    <!-- Add to Cart & Buy Now Forms -->
                    <form method="POST" action="{{ route('shop.cart.add') }}" class="space-y-2.5">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" :value="selectedVariantId">

                        <div class="flex items-center gap-2 text-xs">
                            <label for="qty-select" class="font-medium text-[#0F1111]">Quantity:</label>
                            <select
                                id="qty-select"
                                name="quantity"
                                x-model.number="qty"
                                class="border border-[#D5D9D9] bg-[#F0F2F2] rounded-lg px-2.5 py-1.5 text-xs font-semibold text-[#0F1111] focus:outline-none focus:border-[#007185]"
                            >
                                <template x-for="n in Math.max(1, Math.min(10, isService ? 10 : Math.max(1, activeStock)))" :key="n">
                                    <option :value="n" x-text="n"></option>
                                </template>
                            </select>
                        </div>

                        <button
                            type="submit"
                            :disabled="!isService && activeStock <= 0"
                            class="btn-amz-yellow w-full py-2.5 px-4 text-xs sm:text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            Add to Cart
                        </button>

                        <button
                            type="submit"
                            name="buy_now"
                            value="1"
                            :disabled="!isService && activeStock <= 0"
                            class="btn-amz-orange w-full py-2.5 px-4 text-xs sm:text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            Buy Now
                        </button>
                    </form>

                    <!-- Secure Transaction & Seller Info -->
                    <div class="pt-2 border-t border-gray-100 text-[11px] text-[#565959] space-y-1.5">
                        <div class="flex items-center gap-1.5 text-[#007185]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                            <span>Secure transaction &amp; GST Invoice</span>
                        </div>
                        <div class="grid grid-cols-3 gap-1">
                            <span>Ships from</span>
                            <span class="col-span-2 text-[#0F1111] font-medium truncate">{{ $company->name ?? 'Padhi Cell Point' }}</span>
                            <span>Sold by</span>
                            <span class="col-span-2 text-[#007185] font-medium truncate">{{ $company->name ?? 'Padhi Cell Point' }}</span>
                        </div>
                    </div>

                    <!-- Wishlist Toggle -->
                    <form method="POST" action="{{ route('shop.wishlist.toggle') }}" class="pt-2 border-t border-gray-200">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <button type="submit" class="w-full py-2 px-3 rounded-lg border border-[#D5D9D9] bg-white hover:bg-gray-50 text-xs font-semibold text-[#0F1111] text-left flex items-center justify-between cursor-pointer">
                            <span>{{ $inWish ? 'Saved in Wish List' : 'Add to Wish List' }}</span>
                            <span class="{{ $inWish ? 'text-rose-500' : 'text-gray-400' }}">{{ $inWish ? '♥' : '♡' }}</span>
                        </button>
                    </form>

                    <!-- Direct WhatsApp Inquiry -->
                    <a href="https://wa.me/{{ $waPhone }}?text=Hello,%20I%20am%20inquiring%20about%20{{ urlencode($product->name) }}" target="_blank" rel="noopener" class="block w-full py-2 px-3 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 text-xs font-semibold text-center transition">
                        Ask Store Expert on WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <!-- Product Feature Banner & 4 Spec Highlights -->
        <section class="border-t border-gray-200 pt-6 space-y-4">
            <div class="amz-hero-banner rounded-xl p-6 sm:p-8 text-white grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                <div class="md:col-span-7 space-y-2">
                    <span class="text-xs font-semibold text-[#93C5FD] uppercase tracking-wider">{{ $product->brand->name ?? 'Official' }} Quality Guarantee</span>
                    <h2 class="font-display font-bold text-xl sm:text-2xl">
                        A smarter {{ $product->category->name ?? 'device' }}. Built for everyday reliability.
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-300">
                        100% genuine factory-sealed inventory with official GST invoice and {{ $product->warranty_months ?? 12 }}-month brand warranty.
                    </p>
                </div>
                <div class="md:col-span-5 flex justify-center">
                    <img src="{{ $gallery[0]['url'] }}" alt="{{ $product->name }}" class="h-32 sm:h-40 object-contain rounded-lg bg-white p-2">
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="border border-gray-200 rounded-xl p-3.5 bg-white">
                    <div class="text-[11px] text-[#565959]">Performance</div>
                    <div class="text-xs sm:text-sm font-bold text-[#0F1111] mt-0.5">{{ $product->processor ?: ($product->brand->name ?? 'Official Grade') }}</div>
                </div>
                <div class="border border-gray-200 rounded-xl p-3.5 bg-white">
                    <div class="text-[11px] text-[#565959]">Display / Form</div>
                    <div class="text-xs sm:text-sm font-bold text-[#0F1111] mt-0.5">{{ $product->display_size ?: ($product->category->name ?? 'Retail Pack') }}</div>
                </div>
                <div class="border border-gray-200 rounded-xl p-3.5 bg-white">
                    <div class="text-[11px] text-[#565959]">Power / Battery</div>
                    <div class="text-xs sm:text-sm font-bold text-[#0F1111] mt-0.5">{{ $product->battery ?: 'Tested & Certified' }}</div>
                </div>
                <div class="border border-gray-200 rounded-xl p-3.5 bg-white">
                    <div class="text-[11px] text-[#565959]">Protection</div>
                    <div class="text-xs sm:text-sm font-bold text-[#0F1111] mt-0.5">{{ $product->warranty_months ?? 12 }} Months Warranty</div>
                </div>
            </div>
        </section>

        <!-- Frequently Bought Together (Connected to real DB accessories/wearables) -->
        @if($bundleCandidates->count() > 0 && ($product->type === 'service' || $liveStock > 0))
            @php
                $bundleTotal = $basePrice + $bundleCandidates->sum(fn($b) => (float) $b->selling_price);
            @endphp
            <section class="border-t border-gray-200 pt-6 space-y-4">
                <h2 class="font-display font-bold text-lg text-[#0F1111]">Frequently Bought Together</h2>
                <form method="POST" action="{{ route('shop.cart.add-bundle') }}" class="border border-gray-200 rounded-xl p-4 sm:p-5 bg-white flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    @csrf
                    <input type="hidden" name="product_ids[]" value="{{ $product->id }}">
                    @foreach($bundleCandidates as $cand)
                        <input type="hidden" name="product_ids[]" value="{{ $cand->id }}">
                    @endforeach

                    <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                        <!-- Current Product -->
                        <div class="flex items-center gap-2.5 max-w-[190px]">
                            <img src="{{ $gallery[0]['url'] }}" alt="{{ $product->name }}" class="w-16 h-16 object-contain border border-gray-200 rounded-lg p-1 bg-white shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-medium text-[#0F1111] line-clamp-2">{{ $product->name }}</div>
                                <div class="text-xs font-bold text-[#B12704]">₹{{ number_format($basePrice, 0) }}</div>
                            </div>
                        </div>

                        @foreach($bundleCandidates as $cand)
                            <span class="text-lg font-bold text-[#565959]">+</span>
                            <a href="{{ route('shop.show', $cand->id) }}" class="flex items-center gap-2.5 max-w-[190px] hover:opacity-85">
                                <img src="{{ $catalog->primaryImageFor($cand) }}" alt="{{ $cand->name }}" class="w-16 h-16 object-contain border border-gray-200 rounded-lg p-1 bg-white shrink-0">
                                <div class="min-w-0">
                                    <div class="text-xs font-medium text-[#007185] line-clamp-2">{{ $cand->name }}</div>
                                    <div class="text-xs font-bold text-[#B12704]">₹{{ number_format($cand->selling_price, 0) }}</div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="border-t lg:border-t-0 lg:border-l border-gray-200 pt-3 lg:pt-0 lg:pl-6 space-y-2 shrink-0">
                        <div class="text-xs text-[#565959]">
                            Total Price: <strong class="text-base text-[#B12704]">₹{{ number_format($bundleTotal, 0) }}</strong>
                        </div>
                        <button type="submit" class="btn-amz-yellow w-full lg:w-auto px-5 py-2 text-xs font-bold cursor-pointer">
                            Add all {{ 1 + $bundleCandidates->count() }} to Cart
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <!-- You May Also Like / Related Products -->
        @if($relatedProducts->count() > 0)
            <section class="border-t border-gray-200 pt-6 space-y-4">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-display font-bold text-lg text-[#0F1111]">You May Also Like</h2>
                    <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-[#007185] hover:underline">See more &rsaquo;</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($relatedProducts as $prod)
                        @include('storefront.partials.amz-product-card', ['prod' => $prod])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Recently Viewed Products -->
        @if($recentlyViewed->count() > 0)
            <section class="border-t border-gray-200 pt-6 space-y-4">
                <h2 class="font-display font-bold text-lg text-[#0F1111]">Recently Viewed Products</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($recentlyViewed as $prod)
                        @include('storefront.partials.amz-product-card', ['prod' => $prod])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Customer Ratings & Reviews -->
        <section id="reviews" class="border-t border-gray-200 pt-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 space-y-3">
                <h2 class="font-display font-bold text-lg text-[#0F1111]">Customer Reviews</h2>
                @if($reviewCount > 0)
                    <div class="flex items-center gap-2">
                        <span class="text-lg text-[#FFA41C]">
                            @for($i = 1; $i <= 5; $i++)
                                {{ $i <= round($avgRating) ? '★' : '☆' }}
                            @endfor
                        </span>
                        <span class="text-sm font-bold text-[#0F1111]">{{ number_format($avgRating, 1) }} out of 5</span>
                    </div>
                    <p class="text-xs text-[#565959]">Based on {{ $reviewCount }} customer {{ $reviewCount === 1 ? 'review' : 'reviews' }}</p>
                @else
                    <p class="text-xs text-[#565959]">No reviews yet. Share your experience with this product!</p>
                @endif

                <!-- Write Review Form -->
                <form method="POST" action="{{ route('shop.reviews.store', $product->id) }}" class="border border-gray-200 rounded-xl p-4 bg-[#F7F8F8] space-y-3">
                    @csrf
                    @include('storefront.partials.honeypot')
                    <h3 class="text-sm font-bold text-[#0F1111]">Write a Customer Review</h3>

                    <div>
                        <label class="block text-xs font-semibold text-[#0F1111] mb-1">Your Name</label>
                        <input type="text" name="reviewer_name" required maxlength="80" placeholder="e.g. Rahul Sharma" class="w-full px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0F1111] mb-1">Rating</label>
                        <select name="rating" required class="w-full px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                            <option value="5">★★★★★ — 5 Stars (Excellent)</option>
                            <option value="4">★★★★☆ — 4 Stars (Very Good)</option>
                            <option value="3">★★★☆☆ — 3 Stars (Good)</option>
                            <option value="2">★★☆☆☆ — 2 Stars (Fair)</option>
                            <option value="1">★☆☆☆☆ — 1 Star (Poor)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0F1111] mb-1">Headline (Optional)</label>
                        <input type="text" name="title" maxlength="120" placeholder="Summary of your review" class="w-full px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0F1111] mb-1">Review</label>
                        <textarea name="comment" rows="3" required maxlength="1000" placeholder="What did you like or dislike?" class="w-full px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]"></textarea>
                    </div>

                    <button type="submit" class="btn-amz-yellow w-full py-2 text-xs font-bold cursor-pointer">
                        Submit Review
                    </button>
                </form>
            </div>

            <div class="lg:col-span-8 space-y-3">
                @forelse($reviews as $rev)
                    <div class="border border-gray-200 rounded-xl p-4 bg-white space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#0F1111]">{{ $rev->reviewer_name }}</span>
                            <span class="text-[11px] text-[#565959]">{{ $rev->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-[#FFA41C]">
                                @for($i = 1; $i <= 5; $i++)
                                    {{ $i <= $rev->rating ? '★' : '☆' }}
                                @endfor
                            </span>
                            @if($rev->title)
                                <span class="text-xs font-bold text-[#0F1111]">{{ $rev->title }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-[#0F1111] leading-relaxed">{{ $rev->comment }}</p>
                    </div>
                @empty
                    <div class="border border-dashed border-gray-300 rounded-xl p-8 text-center text-xs text-[#565959]">
                        No customer reviews posted for {{ $product->name }} yet.
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
