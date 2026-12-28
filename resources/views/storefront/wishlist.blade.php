<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Your Wish List — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-7xl mx-auto w-full px-3 sm:px-4 py-6 space-y-5">
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-6 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Your Wish List</h1>
                    <p class="text-xs text-[#565959]">{{ $products->count() }} saved {{ $products->count() === 1 ? 'item' : 'items' }}</p>
                </div>
                <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-[#007185] hover:underline">
                    Browse Store &rarr;
                </a>
            </div>

            @if($products->count() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                    @foreach($products as $prod)
                        @include('storefront.partials.amz-product-card', ['prod' => $prod])
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center space-y-3">
                    <h2 class="text-base font-bold text-[#0F1111]">Your Wish List is empty</h2>
                    <p class="text-xs text-[#565959]">Tap the heart icon on any product to save it here for later.</p>
                    <a href="{{ route('shop.index') }}" class="btn-amz-yellow inline-block px-6 py-2 text-xs font-bold">
                        Explore Smartphones &amp; Deals
                    </a>
                </div>
            @endif
        </div>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
