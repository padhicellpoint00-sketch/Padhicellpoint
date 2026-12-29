<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Checkout — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-6xl mx-auto w-full px-3 sm:px-4 py-6 space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Checkout ({{ $cartSummary['count'] }} {{ $cartSummary['count'] === 1 ? 'item' : 'items' }})</h1>
            <a href="{{ route('shop.cart') }}" class="text-xs font-semibold text-[#007185] hover:underline">&larr; Back to Cart</a>
        </div>

        <form method="POST" action="{{ route('shop.checkout.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf

            <!-- Left: Shipping & Payment Form -->
            <div class="lg:col-span-8 space-y-5">
                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                        <h2 class="font-bold text-base text-[#0F1111]">1. Delivery Address</h2>
                        @if(!auth('customer')->check())
                            <a href="{{ route('shop.login') }}" class="text-xs font-semibold text-[#007185] hover:underline">Sign in to auto-fill &rarr;</a>
                        @endif
                    </div>
                    @php $cust = auth('customer')->user(); @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#0F1111] mb-1">Full Name</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name', $cust?->name) }}" required placeholder="Enter your full name" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                            @error('customer_name') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#0F1111] mb-1">Mobile Number</label>
                            <input type="tel" name="customer_phone" value="{{ old('customer_phone', $cust?->phone) }}" required placeholder="10-digit mobile number" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                            @error('customer_phone') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0F1111] mb-1">Street Address / Flat / Landmark</label>
                        <input type="text" name="address" value="{{ old('address', $cust?->address) }}" required placeholder="Building name, street, locality" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('address') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#0F1111] mb-1">City</label>
                            <input type="text" name="city" value="{{ old('city', $cust?->city) }}" required placeholder="Enter city" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                            @error('city') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#0F1111] mb-1">PIN Code</label>
                            <input type="text" name="pincode" value="{{ old('pincode', $cust?->pincode) }}" required placeholder="6-digit PIN" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                            @error('pincode') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-3">
                    <h2 class="font-bold text-base text-[#0F1111] border-b border-gray-100 pb-2">2. Payment Method</h2>

                    <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="payment_method" value="upi" checked class="mt-0.5">
                        <div>
                            <div class="text-xs sm:text-sm font-bold text-[#0F1111]">UPI (GPay / PhonePe / Paytm)</div>
                            <div class="text-[11px] text-[#565959]">Pay seamlessly upon store confirmation or delivery.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="payment_method" value="cod" class="mt-0.5">
                        <div>
                            <div class="text-xs sm:text-sm font-bold text-[#0F1111]">Cash / Card on Delivery</div>
                            <div class="text-[11px] text-[#565959]">Inspect sealed box and pay on doorstep delivery.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="payment_method" value="store_pickup" class="mt-0.5">
                        <div>
                            <div class="text-xs sm:text-sm font-bold text-[#0F1111]">Pay &amp; Pick Up at Store</div>
                            <div class="text-[11px] text-[#565959]">Reserve stock now and collect with instant GST invoice.</div>
                        </div>
                    </label>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-3">
                    <h2 class="font-bold text-base text-[#0F1111] border-b border-gray-100 pb-2">3. Review Items</h2>
                    @foreach($cartSummary['items'] as $item)
                        <div class="flex items-center gap-3 text-xs py-2 border-b border-gray-100 last:border-b-0">
                            <img src="{{ $item['image'] }}" alt="{{ $item['product']->name }}" class="w-12 h-12 object-contain border border-gray-200 rounded p-1 bg-white shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-[#0F1111] truncate">{{ $item['product']->name }}</div>
                                <div class="text-[#565959]">Qty: {{ $item['quantity'] }} {{ $item['variant'] ? '· ' . $item['variant']->name : '' }}</div>
                            </div>
                            <div class="font-bold text-[#0F1111] shrink-0">₹{{ number_format($item['line_total'], 0) }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Right: Order Summary Box -->
            <div class="lg:col-span-4">
                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-4 lg:sticky lg:top-28">
                    <button type="submit" class="btn-amz-yellow w-full py-2.5 px-4 text-xs sm:text-sm font-bold cursor-pointer">
                        Place Your Order
                    </button>

                    <p class="text-[11px] text-[#565959] text-center">
                        By placing your order, you get an official GST invoice from {{ $company->name ?? 'Padhi Cell Point' }}.
                    </p>

                    <div class="border-t border-gray-200 pt-3 space-y-2 text-xs">
                        <h3 class="font-bold text-sm text-[#0F1111]">Order Summary</h3>
                        <div class="flex justify-between">
                            <span class="text-[#565959]">Items ({{ $cartSummary['count'] }}):</span>
                            <span>₹{{ number_format($cartSummary['mrp_total'], 0) }}</span>
                        </div>
                        @if($cartSummary['savings'] > 0)
                            <div class="flex justify-between text-[#007600]">
                                <span>Store Discount:</span>
                                <span>-₹{{ number_format($cartSummary['savings'], 0) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-[#565959]">Delivery:</span>
                            <span class="text-[#007600] font-semibold">FREE</span>
                        </div>
                        <div class="border-t border-gray-200 pt-2 flex justify-between text-base font-extrabold text-[#B12704]">
                            <span>Order Total:</span>
                            <span>₹{{ number_format($cartSummary['subtotal'], 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
