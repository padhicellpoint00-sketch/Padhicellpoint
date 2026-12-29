<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>My Account — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-6xl mx-auto w-full px-3 sm:px-4 py-6 space-y-6" x-data="{ tab: 'orders' }">
        <!-- Top Account Banner -->
        <div class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-full bg-[#131921] text-[#FFD814] flex items-center justify-center font-display font-bold text-lg shrink-0">
                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                </div>
                <div>
                    <h1 class="font-display font-bold text-lg sm:text-xl text-[#0F1111]">Hello, {{ $customer->name }}</h1>
                    <div class="text-xs text-[#565959] flex flex-wrap items-center gap-2">
                        <span class="font-mono font-semibold">{{ $customer->phone }}</span>
                        @if($customer->email)
                            <span>&bull; {{ $customer->email }}</span>
                        @endif
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">
                            {{ $customer->loyalty_points ?? 0 }} Loyalty Pts
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-center">
                <a href="{{ route('shop.index') }}" class="px-3.5 py-2 rounded-full border border-gray-300 bg-white hover:bg-gray-50 text-xs font-bold text-[#0F1111]">
                    Shop Now
                </a>
                <form method="POST" action="{{ route('shop.logout') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div class="flex items-center gap-2 overflow-x-auto scrollbar-none pb-1 text-xs">
            <button type="button" @click="tab = 'orders'" :class="tab === 'orders' ? 'bg-[#131921] text-white' : 'bg-white text-[#0F1111] border border-gray-200'" class="px-4 py-2 rounded-full font-bold whitespace-nowrap">
                My Orders ({{ $onlineOrders->count() }})
            </button>
            <button type="button" @click="tab = 'repairs'" :class="tab === 'repairs' ? 'bg-[#131921] text-white' : 'bg-white text-[#0F1111] border border-gray-200'" class="px-4 py-2 rounded-full font-bold whitespace-nowrap">
                Repair Bookings ({{ $repairJobs->count() }})
            </button>
            <button type="button" @click="tab = 'sells'" :class="tab === 'sells' ? 'bg-[#131921] text-white' : 'bg-white text-[#0F1111] border border-gray-200'" class="px-4 py-2 rounded-full font-bold whitespace-nowrap">
                Sell Old Phone ({{ $sellRequests->count() }})
            </button>
            <button type="button" @click="tab = 'profile'" :class="tab === 'profile' ? 'bg-[#131921] text-white' : 'bg-white text-[#0F1111] border border-gray-200'" class="px-4 py-2 rounded-full font-bold whitespace-nowrap">
                Saved Address &amp; Profile
            </button>
        </div>

        <!-- Tab 1: Saved Online Orders -->
        <div x-show="tab === 'orders'" class="space-y-3">
            @forelse($onlineOrders as $order)
                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden text-xs">
                    <div class="bg-[#F0F2F2] px-4 py-2.5 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="font-mono font-bold text-[#0F1111]">{{ $order->order_number }}</span>
                            <span class="text-[#565959]">{{ $order->created_at?->format('d M Y, h:i A') }}</span>
                        </div>
                        <span class="font-bold text-[#007600]">
                            {{ $order->sale ? "Approved & Billed ({$order->sale->invoice_number})" : $order->statusLabel() }}
                        </span>
                    </div>
                    <div class="p-4 space-y-2.5">
                        @foreach(($order->items ?? []) as $item)
                            <div class="flex items-center justify-between gap-3">
                                <div class="font-semibold text-[#0F1111]">
                                    {{ $item['name'] ?? 'Product' }}
                                    <span class="text-[#565959] font-normal">&times;{{ $item['quantity'] ?? 1 }}</span>
                                </div>
                                <div class="font-bold">₹{{ number_format((float) ($item['line_total'] ?? 0), 0) }}</div>
                            </div>
                        @endforeach
                        <div class="pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-[#565959]">Total ({{ strtoupper(str_replace('_', ' ', $order->payment_method)) }})</span>
                            <span class="text-sm font-bold text-[#B12704]">₹{{ number_format((float) $order->subtotal, 0) }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-gray-200 rounded-xl p-8 text-center space-y-3">
                    <p class="text-sm font-bold text-[#0F1111]">No orders saved in your account yet.</p>
                    <a href="{{ route('shop.index') }}" class="btn-amz-yellow inline-block px-5 py-2 text-xs font-bold">Browse Products</a>
                </div>
            @endforelse
        </div>

        <!-- Tab 2: Repair Bookings -->
        <div x-show="tab === 'repairs'" x-cloak class="space-y-3">
            @forelse($repairJobs as $job)
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-[#007185]">{{ $job->job_number }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $job->status) }}</span>
                        </div>
                        <div class="font-bold text-sm text-[#0F1111] mt-1">{{ $job->brand }} {{ $job->model }}</div>
                        <div class="text-[#565959]">{{ $job->reported_problem }}</div>
                    </div>
                    <a href="{{ route('shop.repair.track', ['job_number' => $job->job_number]) }}" class="btn-amz-yellow px-4 py-1.5 text-xs font-bold text-center shrink-0">
                        Track Live Status
                    </a>
                </div>
            @empty
                <div class="bg-white border border-gray-200 rounded-xl p-8 text-center space-y-3">
                    <p class="text-sm font-bold text-[#0F1111]">No repair bookings yet.</p>
                    <a href="{{ route('shop.repair') }}" class="btn-amz-yellow inline-block px-5 py-2 text-xs font-bold">Book Repair Online</a>
                </div>
            @endforelse
        </div>

        <!-- Tab 3: Sell Old Phone Requests -->
        <div x-show="tab === 'sells'" x-cloak class="space-y-3">
            @forelse($sellRequests as $ex)
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-bold text-sm text-[#0F1111]">{{ $ex->old_brand }} {{ $ex->old_model }}</div>
                        <div class="text-[#565959]">Submitted {{ $ex->created_at?->format('d M Y') }} &bull; Est: ₹{{ number_format((float) $ex->estimated_value, 0) }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full font-bold text-[11px] uppercase {{ $ex->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $ex->status }}
                    </span>
                </div>
            @empty
                <div class="bg-white border border-gray-200 rounded-xl p-8 text-center space-y-3">
                    <p class="text-sm font-bold text-[#0F1111]">No Sell Old Phone requests yet.</p>
                    <a href="{{ route('shop.sell') }}" class="btn-amz-orange inline-block px-5 py-2 text-xs font-bold">Get Instant Quote</a>
                </div>
            @endforelse
        </div>

        <!-- Tab 4: Profile & Saved Address -->
        <div x-show="tab === 'profile'" x-cloak class="bg-white border border-gray-200 rounded-xl p-5 max-w-2xl">
            <h2 class="font-bold text-base text-[#0F1111] mb-3">Saved Delivery Details</h2>
            <form method="POST" action="{{ route('shop.account.update') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-[#0F1111] mb-1">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-[#0F1111] mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-[#0F1111] mb-1">Delivery Address</label>
                    <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-[#0F1111] mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city', $customer->city) }}" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-[#0F1111] mb-1">PIN Code</label>
                        <input type="text" name="pincode" value="{{ old('pincode', $customer->pincode) }}" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                </div>
                <button type="submit" class="btn-amz-yellow px-6 py-2 text-xs font-bold">Save Profile</button>
            </form>
        </div>
    </main>

    @include('storefront.partials.amz-footer')
</body>
</html>
