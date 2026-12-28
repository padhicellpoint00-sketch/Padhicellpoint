@php
    $effPrice = $catalog->effectivePrice($prod);
    $effMrp = $catalog->effectiveMrp($prod);
    $discountPct = $effMrp > $effPrice ? (int) round((($effMrp - $effPrice) / $effMrp) * 100) : 0;
    $stockQty = $catalog->liveStock($prod);
    $inStock = $prod->type === 'service' || $stockQty > 0;
    $revCount = $prod->relationLoaded('reviews') ? $prod->reviews->count() : 0;
    $avgStars = $revCount > 0 ? round((float) $prod->reviews->avg('rating'), 1) : 0;
    $inWish = in_array($prod->id, $wishlistIds ?? [], true);
@endphp

<div class="amz-card p-3 sm:p-4 flex flex-col justify-between relative">
    <!-- Top Row: Brand & Wishlist Heart -->
    <div class="flex items-center justify-between gap-1 mb-2">
        <span class="text-[10px] font-bold uppercase tracking-wider text-[#007185] truncate">
            {{ $prod->brand->name ?? 'Store' }}
        </span>
        <form method="POST" action="{{ route('shop.wishlist.toggle') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $prod->id }}">
            <button type="submit" aria-label="Toggle wishlist" class="p-1 rounded-full hover:bg-gray-100 transition-colors {{ $inWish ? 'text-rose-500' : 'text-gray-400 hover:text-gray-600' }}">
                <svg class="w-4 h-4 {{ $inWish ? 'fill-current' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </button>
        </form>
    </div>

    <!-- Product Image -->
    <a href="{{ route('shop.show', $prod->id) }}" class="block h-36 sm:h-44 flex items-center justify-center bg-white rounded-lg p-2 mb-2.5 overflow-hidden group">
        <img
            src="{{ $catalog->primaryImageFor($prod) }}"
            alt="{{ $prod->name }}"
            class="max-h-full w-auto object-contain group-hover:scale-105 transition-transform duration-200"
            loading="lazy"
            decoding="async"
        >
    </a>

    <!-- Title, Rating & Stock -->
    <div class="space-y-1.5 flex-1">
        <a href="{{ route('shop.show', $prod->id) }}" class="block">
            <h3 class="text-xs sm:text-sm font-medium text-[#0F1111] hover:text-[#C7511F] leading-snug line-clamp-2">
                {{ $prod->name }}
            </h3>
        </a>

        <!-- Real Reviews or Verified Status -->
        @if($revCount > 0)
            <div class="flex items-center gap-1 text-[11px]">
                <span class="font-bold text-[#0F1111]">{{ number_format($avgStars, 1) }}</span>
                <span class="text-[#FFA41C] tracking-tight">★</span>
                <span class="text-[#007185]">({{ $revCount }})</span>
            </div>
        @else
            <div class="text-[11px] text-[#565959]">
                {{ $prod->category->name ?? 'Electronics' }}
            </div>
        @endif

        <!-- Price & MRP Discount -->
        <div class="pt-0.5">
            @if($discountPct > 0)
                <span class="inline-block text-[10px] font-bold bg-[#CC0C39] text-white px-1.5 py-0.5 rounded-xs mb-1">
                    {{ $discountPct }}% off
                </span>
            @endif
            <div class="flex items-baseline gap-1.5 flex-wrap">
                <span class="text-base sm:text-lg font-bold text-[#0F1111]">
                    <span class="text-xs align-top font-normal">₹</span>{{ number_format($effPrice, 0) }}
                </span>
                @if($effMrp > $effPrice)
                    <span class="text-[11px] text-[#565959] line-through">₹{{ number_format($effMrp, 0) }}</span>
                @endif
            </div>
        </div>

        <!-- Real Stock & Free Delivery -->
        <div class="text-[11px] leading-tight">
            @if($prod->type === 'service')
                <span class="text-[#007600] font-semibold">Service Available</span>
                <span class="text-[#565959] block">30-Min In-Store</span>
            @elseif($stockQty > 0)
                <span class="text-[#007600] font-semibold">In stock ({{ $stockQty }} left)</span>
                <span class="text-[#565959] block">FREE Delivery</span>
            @else
                <span class="text-[#CC0C39] font-semibold">Out of stock</span>
            @endif
        </div>
    </div>

    <!-- Yellow Add to Cart / View Specs -->
    <div class="pt-3 mt-2">
        @if($inStock)
            <form method="POST" action="{{ route('shop.cart.add') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $prod->id }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn-amz-yellow w-full py-1.5 sm:py-2 px-3 text-xs font-semibold text-center cursor-pointer">
                    Add to Cart
                </button>
            </form>
        @else
            <a href="{{ route('shop.show', $prod->id) }}" class="block w-full py-1.5 sm:py-2 px-3 rounded-full border border-[#D5D9D9] bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-[#0F1111] text-center">
                View Details
            </a>
        @endif
    </div>
</div>
