@php
    $cartCount = $cartSummary['count'] ?? 0;
    $wishCount = isset($wishlistIds) ? count($wishlistIds) : 0;
@endphp

<div x-data="{ drawerOpen: false, accountSheet: false }">
    <!-- Primary Liquid Glass Dark Navy Header -->
    <header class="liquid-glass-header text-white sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-2 sm:py-2.5 flex items-center justify-between gap-2 sm:gap-4">
            <!-- Left: Hamburger (Mobile) + Brand Logo & Name -->
            <div class="flex items-center gap-2 min-w-0">
                <button
                    type="button"
                    @click="drawerOpen = true"
                    aria-label="Open categories menu"
                    class="lg:hidden p-1.5 -ml-1 rounded-lg bg-white/10 border border-white/15 text-white hover:bg-white/20 shrink-0 transition"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <a href="{{ route('shop.index') }}" class="flex items-center gap-2 min-w-0 group py-0.5">
                    <img
                        src="{{ asset('images/padhi-logo.webp') }}"
                        alt="{{ $company->name ?? 'Padhi Cell Point' }} Logo"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-contain shrink-0 drop-shadow-[0_2px_10px_rgba(255,216,20,0.35)]"
                    >
                    <div class="min-w-0 leading-tight">
                        <span class="font-display font-bold text-white text-sm sm:text-base tracking-tight truncate block">
                            {{ $company->name ?? 'Padhi Cell Point' }}
                        </span>
                        <span class="text-[10px] text-gray-300 hidden sm:block truncate">
                            India's Trusted Mobile Store
                        </span>
                    </div>
                </a>
            </div>

            <!-- Deliver to India (Desktop/Tablet) -->
            <a href="{{ route('shop.index') }}#branches" class="hidden md:flex items-center gap-1.5 px-2 py-1 rounded hover:outline hover:outline-1 hover:outline-white/40 shrink-0">
                <svg class="w-4 h-4 text-white shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <div class="leading-tight">
                    <span class="text-[10px] text-gray-300 block">Deliver to</span>
                    <span class="text-xs font-bold text-white block">India</span>
                </div>
            </a>

            <!-- Center Desktop Search Bar with Autocomplete -->
            <div class="hidden lg:block flex-1 max-w-2xl relative" x-data="searchAutocomplete('{{ route('shop.suggestions') }}', '{{ addslashes(request('search', '')) }}')">
                <form method="GET" action="{{ route('shop.index') }}" class="liquid-glass-search flex items-stretch rounded-xl overflow-hidden focus-within:ring-2 focus-within:ring-[#FFD814]">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <input
                        type="text"
                        name="search"
                        x-model="query"
                        @input="fetchSuggestions()"
                        @focus="if (results.length) open = true"
                        @click.outside="open = false"
                        autocomplete="off"
                        placeholder="Search smartphones, iPhone, Samsung, OnePlus, earbuds..."
                        class="flex-1 px-3.5 py-2 text-sm text-[#0F1111] placeholder:text-gray-500 focus:outline-none"
                    >
                    <button type="submit" aria-label="Search" class="px-4 bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] flex items-center justify-center transition-colors shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>
                </form>

                <!-- Search Suggestions Dropdown -->
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1 bg-white text-[#0F1111] rounded-lg shadow-xl border border-gray-200 overflow-hidden z-50">
                    <template x-for="item in results" :key="item.id">
                        <a :href="item.url" class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-gray-50 border-b border-gray-100 last:border-b-0">
                            <img :src="item.image" :alt="item.name" class="w-9 h-9 object-contain bg-white rounded shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold text-[#0F1111] truncate" x-text="item.name"></div>
                                <div class="text-[11px] text-[#565959]" x-text="`${item.brand} · ${item.category}`"></div>
                            </div>
                            <span class="text-xs font-bold text-[#0F1111] shrink-0" x-text="`₹${item.price}`"></span>
                        </a>
                    </template>
                </div>
            </div>

            <!-- Right: Account & Orders, Wishlist, Cart -->
            @php $shopUser = auth('customer')->user(); @endphp
            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <!-- Account & Orders Dropdown -->
                <div class="relative hidden sm:block" x-data="{ accOpen: false }">
                    <button type="button" @click="accOpen = !accOpen" class="text-left px-2 py-1 rounded hover:outline hover:outline-1 hover:outline-white/40 leading-tight">
                        <span class="text-[10px] text-gray-300 block">
                            {{ $shopUser ? 'Hello, ' . strtok($shopUser->name, ' ') : 'Hello, Sign in' }}
                        </span>
                        <span class="text-xs font-bold text-white inline-flex items-center gap-1">
                            Account &amp; Orders
                            <svg class="w-3 h-3 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        </span>
                    </button>

                    <div x-show="accOpen" @click.outside="accOpen = false" x-cloak class="absolute right-0 mt-1.5 w-56 bg-white text-[#0F1111] rounded-lg shadow-xl border border-gray-200 py-2 z-50 text-xs">
                        @if($shopUser)
                            <a href="{{ route('shop.account') }}" class="block px-4 py-2 hover:bg-gray-100 font-bold text-[#007185]">My Account &amp; History</a>
                        @else
                            <div class="px-4 py-2 border-b border-gray-100 space-y-1.5">
                                <a href="{{ route('shop.login') }}" class="btn-amz-yellow block w-full py-1.5 text-center font-bold">Sign In</a>
                                <div class="text-[10px] text-center text-[#565959]">New customer? <a href="{{ route('shop.register') }}" class="text-[#007185] font-semibold hover:underline">Create account</a></div>
                            </div>
                        @endif
                        <a href="{{ route('shop.orders') }}" class="block px-4 py-2 hover:bg-gray-100 font-semibold">My Orders</a>
                        <a href="{{ route('shop.wishlist') }}" class="flex items-center justify-between px-4 py-2 hover:bg-gray-100 font-semibold">
                            <span>Wish List</span>
                            @if($wishCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-gray-100 text-[10px]">{{ $wishCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('shop.repair.track') }}" class="block px-4 py-2 hover:bg-gray-100 font-semibold">Track Repair Status</a>
                        @if($shopUser)
                            <form method="POST" action="{{ route('shop.logout') }}" class="border-t border-gray-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 hover:bg-rose-50 text-rose-600 font-semibold">Sign Out</button>
                            </form>
                        @endif
                    </div>
                </div>

                <!-- Returns & Orders (Desktop) -->
                <a href="{{ route('shop.orders') }}" class="hidden xl:block px-2 py-1 rounded hover:outline hover:outline-1 hover:outline-white/40 leading-tight">
                    <span class="text-[10px] text-gray-300 block">Returns</span>
                    <span class="text-xs font-bold text-white block">&amp; Orders</span>
                </a>

                <!-- Wishlist Icon (Compact on Mobile/Desktop) -->
                <a href="{{ route('shop.wishlist') }}" aria-label="Wishlist" class="relative p-1.5 sm:px-2.5 sm:py-1.5 rounded-lg bg-white/10 border border-white/15 hover:bg-white/20 flex items-center gap-1 transition">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    @if($wishCount > 0)
                        <span class="text-[10px] font-bold bg-[#FFD814] text-[#131921] rounded-full px-1.5 leading-4">{{ $wishCount }}</span>
                    @endif
                </a>

                <!-- Cart Icon with Live Count -->
                <a href="{{ route('shop.cart') }}" class="relative flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white/10 border border-white/15 hover:bg-white/20 transition">
                    <div class="relative">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span class="absolute -top-1.5 -right-2 min-w-[18px] h-[18px] px-1 rounded-full bg-[#FFA41C] text-[#131921] text-[11px] font-extrabold flex items-center justify-center leading-none shadow-xs">
                            {{ $cartCount }}
                        </span>
                    </div>
                    <span class="hidden sm:inline text-xs font-bold text-white">Cart</span>
                </a>
            </div>
        </div>

        <!-- Mobile Compact Search Row (< lg) -->
        <div class="lg:hidden px-3 pb-2.5 relative" x-data="searchAutocomplete('{{ route('shop.suggestions') }}', '{{ addslashes(request('search', '')) }}')">
            <form method="GET" action="{{ route('shop.index') }}" class="liquid-glass-search flex items-stretch rounded-xl overflow-hidden">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input
                    type="text"
                    name="search"
                    x-model="query"
                    @input="fetchSuggestions()"
                    @focus="if (results.length) open = true"
                    @click.outside="open = false"
                    autocomplete="off"
                    placeholder="Search Padhi Cell Point..."
                    class="flex-1 min-w-0 px-3 py-2 text-sm text-[#0F1111] placeholder:text-gray-500 focus:outline-none"
                >
                <button type="submit" aria-label="Search" class="px-4 bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </form>

            <!-- Mobile Suggestions Dropdown -->
            <div x-show="open" x-cloak class="absolute left-3 right-3 mt-1 bg-white text-[#0F1111] rounded-lg shadow-xl border border-gray-200 overflow-hidden z-50">
                <template x-for="item in results" :key="item.id">
                    <a :href="item.url" class="flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50 border-b border-gray-100 last:border-b-0">
                        <img :src="item.image" :alt="item.name" class="w-9 h-9 object-contain bg-white rounded shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-[#0F1111] truncate" x-text="item.name"></div>
                            <div class="text-[11px] text-[#565959]" x-text="item.brand"></div>
                        </div>
                        <span class="text-xs font-bold text-[#0F1111] shrink-0" x-text="`₹${item.price}`"></span>
                    </a>
                </template>
            </div>
        </div>

        <!-- Secondary Liquid Glass Navigation Row -->
        <nav class="liquid-glass-subnav text-white text-xs">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 flex items-center gap-1.5 overflow-x-auto scrollbar-none py-1.5">
                <button type="button" @click="drawerOpen = true" class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold hover:bg-white/15 whitespace-nowrap shrink-0 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>All</span>
                </button>
                <a href="{{ route('shop.index') }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request()->routeIs('shop.index') && !request('category') && !request('deals') && !request('bestsellers') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Home
                </a>
                <a href="{{ route('shop.index', ['category' => 'smartphones']) }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request('category') === 'smartphones' ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Buy Mobiles
                </a>
                <a href="{{ route('shop.used') }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request()->routeIs('shop.used') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Used / Refurbished
                </a>
                <a href="{{ route('shop.sell') }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request()->routeIs('shop.sell') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Sell Old Phone
                </a>
                <a href="{{ route('shop.repair') }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request()->routeIs('shop.repair') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Book Repair
                </a>
                <a href="{{ route('shop.repair.track') }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request()->routeIs('shop.repair.track') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Track Repair
                </a>
                <a href="{{ route('shop.index', ['category' => 'accessories']) }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request('category') === 'accessories' ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Accessories
                </a>
                <a href="{{ route('shop.index', ['deals' => 1]) }}" class="px-3 py-1 rounded-full hover:bg-white/15 font-medium whitespace-nowrap shrink-0 transition {{ request('deals') ? 'bg-white/15 border border-white/25 text-[#FFD814] font-semibold' : '' }}">
                    Today's Deals
                </a>
            </div>
        </nav>
    </header>

    <!-- Mobile & All-Categories Slide-Over Drawer -->
    <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 flex">
        <div @click="drawerOpen = false" class="fixed inset-0 bg-black/50"></div>
        <aside class="relative w-80 max-w-[85vw] bg-white text-[#0F1111] h-full overflow-y-auto shadow-2xl z-10 flex flex-col">
            <div class="bg-[#232F3E] text-white px-4 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/padhi-logo.webp') }}" alt="{{ $company->name ?? 'Padhi Cell Point' }} Logo" class="w-9 h-9 rounded-full object-contain shrink-0">
                    <div class="font-bold text-sm">Browse {{ $company->name ?? 'Padhi Cell Point' }}</div>
                </div>
                <button type="button" @click="drawerOpen = false" class="p-1 text-white hover:bg-white/10 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-4 space-y-5 text-sm flex-1">
                <div>
                    <h4 class="font-bold text-xs uppercase tracking-wider text-[#565959] mb-2">Online Services</h4>
                    <ul class="space-y-1">
                        <li><a href="{{ route('shop.index', ['category' => 'smartphones']) }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-semibold text-[#0F1111]">Buy New Mobiles</a></li>
                        <li><a href="{{ route('shop.used') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-semibold text-[#0F1111]">Buy Certified Used Phones</a></li>
                        <li><a href="{{ route('shop.sell') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-semibold text-[#007185]">Sell Old Phone Online</a></li>
                        <li><a href="{{ route('shop.repair') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-semibold text-[#007185]">Book Mobile Repair Online</a></li>
                        <li><a href="{{ route('shop.repair.track') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-semibold text-[#0F1111]">Track Repair Ticket</a></li>
                    </ul>
                </div>

                <div class="border-t border-gray-200 pt-4">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-[#565959] mb-2">Shop by Category</h4>
                    <ul class="space-y-1">
                        <li><a href="{{ route('shop.index') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium">All Products</a></li>
                        @foreach($categories as $cat)
                            <li><a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium">{{ $cat->name }}</a></li>
                        @endforeach
                        <li><a href="{{ route('shop.index', ['deals' => 1]) }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium text-[#CC0C39]">Today's Deals</a></li>
                    </ul>
                </div>

                @isset($brands)
                    @if($brands->count() > 0)
                        <div class="border-t border-gray-200 pt-4">
                            <h4 class="font-bold text-xs uppercase tracking-wider text-[#565959] mb-2">Shop by Brand</h4>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($brands as $brandItem)
                                    <a href="{{ route('shop.index', ['brand' => $brandItem->slug]) }}" class="px-2.5 py-1 rounded-full border border-gray-300 bg-gray-50 hover:bg-[#FFD814] hover:border-[#FCD200] text-xs font-medium text-[#0F1111]">
                                        {{ $brandItem->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endisset

                <div class="border-t border-gray-200 pt-4">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-[#565959] mb-2">Your Account</h4>
                    <ul class="space-y-1">
                        @if(auth('customer')->check())
                            <li><a href="{{ route('shop.account') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-bold text-[#007185]">My Account ({{ auth('customer')->user()->name }})</a></li>
                        @else
                            <li><a href="{{ route('shop.login') }}" class="block py-2 px-2.5 rounded-lg bg-[#FFD814] font-bold text-center text-[#131921]">Sign In / Register</a></li>
                        @endif
                        <li><a href="{{ route('shop.cart') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium">Shopping Cart ({{ $cartCount }})</a></li>
                        <li><a href="{{ route('shop.wishlist') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium">Wish List ({{ $wishCount }})</a></li>
                        <li><a href="{{ route('shop.orders') }}" class="block py-2 px-2.5 rounded-lg hover:bg-gray-100 font-medium">Your Orders</a></li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>

    <!-- Flash Notifications -->
    @if(session('success') || session('error'))
        <div class="max-w-7xl mx-auto px-3 sm:px-4 pt-3">
            @if(session('success'))
                <div class="rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-2.5 text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
                    <span>{{ session('success') }}</span>
                    <a href="{{ route('shop.cart') }}" class="text-[#007185] font-bold hover:underline shrink-0">View Cart &rarr;</a>
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-lg border border-rose-300 bg-rose-50 text-rose-900 px-4 py-2.5 text-xs sm:text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    <!-- Android Sticky Liquid Glass Bottom Navigation Bar (Buy, Sell, Repair, Cart, Account) -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 liquid-glass-bottom">
        <div class="grid grid-cols-5 h-14 text-[10px] font-semibold text-[#565959]">
            <a href="{{ route('shop.index') }}" class="flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('shop.index') ? 'text-[#007185]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Buy</span>
            </a>

            <a href="{{ route('shop.sell') }}" class="flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('shop.sell') ? 'text-[#007185]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Sell</span>
            </a>

            <a href="{{ route('shop.repair') }}" class="flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('shop.repair', 'shop.repair.track') ? 'text-[#007185]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                <span>Repair</span>
            </a>

            <a href="{{ route('shop.cart') }}" class="relative flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('shop.cart') ? 'text-[#007185]' : '' }}">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span class="absolute -top-1 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#FFA41C] text-[#131921] text-[10px] font-extrabold flex items-center justify-center">
                        {{ $cartCount }}
                    </span>
                </div>
                <span>Cart</span>
            </a>

            <button type="button" @click="accountSheet = !accountSheet" class="flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('shop.orders', 'shop.wishlist') ? 'text-[#007185]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>Account</span>
            </button>
        </div>
    </nav>

    <!-- Mobile Account Quick Sheet -->
    <div x-show="accountSheet" x-cloak class="md:hidden fixed inset-0 z-50 flex items-end">
        <div @click="accountSheet = false" class="fixed inset-0 bg-black/40"></div>
        <div class="relative w-full bg-white rounded-t-2xl p-5 pb-8 z-10 space-y-2 text-sm font-semibold text-[#0F1111]">
            <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                <span class="font-bold text-base">
                    {{ auth('customer')->check() ? 'Hi, ' . auth('customer')->user()->name : 'Customer Account' }}
                </span>
                <button type="button" @click="accountSheet = false" class="p-1 text-gray-500">✕</button>
            </div>
            @if(auth('customer')->check())
                <a href="{{ route('shop.account') }}" class="block py-2.5 px-3 rounded-lg bg-slate-50 text-[#007185] font-bold">My Account &amp; Saved History</a>
                <a href="{{ route('shop.orders') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Your Orders</a>
                <a href="{{ route('shop.wishlist') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Wish List ({{ $wishCount }})</a>
                <a href="{{ route('shop.repair.track') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Track Repair Status</a>
                <form method="POST" action="{{ route('shop.logout') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full text-left py-2.5 px-3 rounded-lg bg-rose-50 text-rose-700 font-bold">Sign Out</button>
                </form>
            @else
                <a href="{{ route('shop.login') }}" class="btn-amz-yellow block w-full py-2.5 text-center font-bold">Sign In to Your Account</a>
                <a href="{{ route('shop.register') }}" class="block py-2.5 px-3 rounded-lg border border-gray-200 text-center hover:bg-gray-50">Create New Account</a>
                <a href="{{ route('shop.orders') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Your Orders</a>
                <a href="{{ route('shop.wishlist') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Wish List ({{ $wishCount }})</a>
                <a href="{{ route('shop.repair.track') }}" class="block py-2.5 px-3 rounded-lg hover:bg-gray-50">Track Repair Status</a>
            @endif
        </div>
    </div>
</div>
