<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Your Orders — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-5xl mx-auto w-full px-3 sm:px-4 py-6 space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Your Orders</h1>
            <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-[#007185] hover:underline">&larr; Back to Store</a>
        </div>

        @forelse($orders as $order)
            @php
                $waLines = collect($order['items'])->map(fn($i) => "- {$i['name']}" . ($i['variant'] ? " ({$i['variant']})" : '') . " x{$i['quantity']} = Rs " . number_format($i['line_total'], 0))->join("\n");
                $waOrderMsg = "Hello " . ($company->name ?? 'Padhi Cell Point') . ", I placed Order {$order['order_number']}:\n{$waLines}\nTotal: Rs " . number_format($order['subtotal'], 0) . "\nName: {$order['customer']['customer_name']}, Phone: {$order['customer']['customer_phone']}";
            @endphp
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="bg-[#F0F2F2] px-4 py-3 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                        <div>
                            <span class="text-[#565959] uppercase text-[10px] block">Order Placed</span>
                            <span class="font-semibold">{{ $order['placed_at'] }}</span>
                        </div>
                        <div>
                            <span class="text-[#565959] uppercase text-[10px] block">Total</span>
                            <span class="font-bold">₹{{ number_format($order['subtotal'], 0) }}</span>
                        </div>
                        <div>
                            <span class="text-[#565959] uppercase text-[10px] block">Ship To</span>
                            <span class="font-semibold text-[#007185]">{{ $order['customer']['customer_name'] }} ({{ $order['customer']['city'] }})</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-[#565959] uppercase text-[10px] block">Order #</span>
                        <span class="font-mono font-bold text-[#0F1111]">{{ $order['order_number'] }}</span>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs sm:text-sm font-bold text-[#007600]">{{ $order['status'] }}</span>
                        <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode($waOrderMsg) }}" target="_blank" rel="noopener" class="btn-amz-yellow px-4 py-1.5 text-xs font-bold">
                            Send Order Details on WhatsApp
                        </a>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach($order['items'] as $item)
                            <div class="py-3 flex items-center gap-3 text-xs">
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-14 h-14 object-contain border border-gray-200 rounded-lg p-1 bg-white shrink-0">
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('shop.show', $item['product_id']) }}" class="font-semibold text-[#007185] hover:underline block truncate">
                                        {{ $item['name'] }}
                                    </a>
                                    @if($item['variant'])
                                        <span class="text-[#565959]">{{ $item['variant'] }}</span>
                                    @endif
                                    <div class="text-[#565959]">Qty: {{ $item['quantity'] }}</div>
                                </div>
                                <div class="font-bold text-[#0F1111] shrink-0">₹{{ number_format($item['line_total'], 0) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-xl p-10 text-center space-y-3">
                <h2 class="text-base font-bold text-[#0F1111]">You haven't placed any orders yet.</h2>
                <p class="text-xs text-[#565959]">Orders you place from your Cart or Buy Now will appear here.</p>
                <a href="{{ route('shop.index') }}" class="btn-amz-yellow inline-block px-6 py-2 text-xs font-bold">
                    Start Shopping
                </a>
            </div>
        @endforelse
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
