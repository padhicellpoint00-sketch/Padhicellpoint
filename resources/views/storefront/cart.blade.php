<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Shopping Cart — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-7xl mx-auto w-full px-3 sm:px-4 py-6 space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Cart Items List -->
            <div class="lg:col-span-8 bg-white border border-gray-200 rounded-xl p-4 sm:p-6 space-y-4">
                <div class="flex items-baseline justify-between border-b border-gray-200 pb-3">
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Shopping Cart</h1>
                    <span class="text-xs text-[#565959] hidden sm:inline">Price</span>
                </div>

                @forelse($cartSummary['items'] as $item)
                    <div class="flex flex-col sm:flex-row gap-4 py-4 border-b border-gray-100 last:border-b-0">
                        <a href="{{ route('shop.show', $item['product']->id) }}" class="w-24 h-24 sm:w-28 sm:h-28 rounded-lg border border-gray-200 p-2 bg-white flex items-center justify-center shrink-0">
                            <img src="{{ $item['image'] }}" alt="{{ $item['product']->name }}" class="max-h-full max-w-full object-contain">
                        </a>

                        <div class="flex-1 min-w-0 space-y-1.5">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('shop.show', $item['product']->id) }}" class="text-sm sm:text-base font-semibold text-[#0F1111] hover:text-[#C7511F] leading-snug">
                                    {{ $item['product']->name }}
                                </a>
                                <div class="text-sm sm:text-base font-bold text-[#0F1111] shrink-0">
                                    ₹{{ number_format($item['line_total'], 0) }}
                                </div>
                            </div>

                            @if($item['variant'])
                                <div class="text-xs text-[#565959]">Option: <strong class="text-[#0F1111]">{{ $item['variant']->name }}</strong></div>
                            @endif

                            <div class="text-xs text-[#007600] font-semibold">
                                {{ $item['product']->type === 'service' ? 'Service Available' : 'In Stock' }} &bull; FREE Delivery
                            </div>

                            <!-- Quantity Update & Remove -->
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <form method="POST" action="{{ route('shop.cart.update') }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input type="hidden" name="key" value="{{ $item['key'] }}">
                                    <label class="text-xs text-[#565959]">Qty:</label>
                                    <select name="quantity" onchange="this.form.submit()" class="text-xs font-semibold border border-[#D5D9D9] bg-[#F0F2F2] rounded-lg px-2.5 py-1">
                                        @for($q = 1; $q <= min(10, max(1, $item['max_stock'])); $q++)
                                            <option value="{{ $q }}" @selected($item['quantity'] === $q)>{{ $q }}</option>
                                        @endfor
                                    </select>
                                </form>

                                <span class="text-gray-300">|</span>

                                <form method="POST" action="{{ route('shop.cart.remove') }}">
                                    @csrf
                                    <input type="hidden" name="key" value="{{ $item['key'] }}">
                                    <button type="submit" class="text-xs font-semibold text-[#007185] hover:underline cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center space-y-3">
                        <h2 class="text-base font-bold text-[#0F1111]">Your {{ $company->name ?? 'Padhi Cell Point' }} Cart is empty.</h2>
                        <p class="text-xs text-[#565959]">Explore smartphones, earbuds, chargers, and certified service deals.</p>
                        <a href="{{ route('shop.index') }}" class="btn-amz-yellow inline-block px-6 py-2 text-xs sm:text-sm font-bold">
                            Continue Shopping
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- Subtotal & Checkout Box -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-4">
                    @if($cartSummary['count'] > 0)
                        <div class="text-xs text-[#007600] font-semibold">
                            Your order is eligible for FREE Store Pickup or Delivery.
                        </div>
                        <div class="space-y-1">
                            <div class="text-sm sm:text-base text-[#0F1111]">
                                Subtotal ({{ $cartSummary['count'] }} {{ $cartSummary['count'] === 1 ? 'item' : 'items' }}):
                                <strong class="text-lg font-extrabold">₹{{ number_format($cartSummary['subtotal'], 0) }}</strong>
                            </div>
                            @if($cartSummary['savings'] > 0)
                                <div class="text-xs text-[#007600] font-semibold">
                                    Total M.R.P. Savings: ₹{{ number_format($cartSummary['savings'], 0) }}
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('shop.checkout') }}" class="btn-amz-yellow block w-full py-2.5 px-4 text-xs sm:text-sm font-bold text-center">
                            Proceed to Checkout
                        </a>
                        <a href="{{ route('shop.index') }}" class="block w-full py-2 px-4 rounded-full border border-[#D5D9D9] bg-white hover:bg-gray-50 text-xs font-semibold text-center">
                            Continue Shopping
                        </a>
                    @else
                        <div class="text-xs text-[#565959]">Add items to your cart to proceed to checkout.</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recommended Products -->
        @if($recommended->count() > 0)
            <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 space-y-4">
                <h2 class="font-display font-bold text-base sm:text-lg text-[#0F1111]">Popular in Store</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                    @foreach($recommended as $prod)
                        @include('storefront.partials.amz-product-card', ['prod' => $prod])
                    @endforeach
                </div>
            </div>
        @endif
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
