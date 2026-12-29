<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Page Not Found (404) — Padhi Cell Point</title>
    <meta name="description" content="This page could not be found on Padhi Cell Point. Return to shop mobiles, certified used phones, or repair booking.">
    <meta name="robots" content="noindex, follow">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F9FA] text-[#0F1111] antialiased min-h-screen flex flex-col">
    <header class="bg-[#131921] text-white px-4 py-3 border-b border-slate-800">
        <div class="max-w-5xl mx-auto flex items-center justify-between">
            <a href="{{ route('shop.index') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/padhi-logo.webp') }}" alt="Padhi Cell Point Logo" class="w-9 h-9 rounded-full object-contain">
                <span class="font-bold text-base tracking-tight">Padhi Cell Point</span>
            </a>
            <a href="{{ route('shop.index') }}" class="px-3.5 py-1.5 rounded-lg bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] text-xs font-bold">
                Go to Store
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="max-w-lg w-full bg-white border border-gray-200 rounded-2xl shadow-sm p-6 sm:p-8 text-center space-y-5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#EAF1FC] text-[#131921] font-extrabold text-xl">
                404
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#0F1111]">Oops! We couldn't find that page</h1>
                <p class="text-xs sm:text-sm text-[#4B5563] mt-1.5">
                    The product or link you opened may have moved or sold out. Search below or jump back to our main sections.
                </p>
            </div>

            <form action="{{ route('shop.index') }}" method="GET" class="flex items-stretch rounded-xl border border-gray-300 overflow-hidden focus-within:ring-2 focus-within:ring-[#FFD814]">
                <input type="text" name="search" placeholder="Search iPhone, Samsung, OnePlus, accessories..." class="flex-1 px-3.5 py-2.5 text-xs sm:text-sm text-[#0F1111] focus:outline-none">
                <button type="submit" class="px-4 bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] text-xs font-bold cursor-pointer">
                    Search
                </button>
            </form>

            <div class="grid grid-cols-2 gap-2.5 pt-2 text-xs font-bold">
                <a href="{{ route('shop.index') }}" class="py-2.5 px-3 rounded-lg bg-[#131921] text-white hover:bg-[#232F3E]">
                    Shop Mobiles
                </a>
                <a href="{{ route('shop.used') }}" class="py-2.5 px-3 rounded-lg bg-gray-100 text-[#0F1111] hover:bg-gray-200 border border-gray-200">
                    Used Phones
                </a>
                <a href="{{ route('shop.sell') }}" class="py-2.5 px-3 rounded-lg bg-[#FFA41C] text-[#0F1111] hover:opacity-95">
                    Sell Old Phone
                </a>
                <a href="{{ route('shop.repair') }}" class="py-2.5 px-3 rounded-lg bg-gray-100 text-[#0F1111] hover:bg-gray-200 border border-gray-200">
                    Book Repair
                </a>
            </div>
        </div>
    </main>

    <footer class="py-4 text-center text-[11px] text-[#4B5563]">
        &copy; {{ date('Y') }} Padhi Cell Point &bull; <a href="{{ route('privacy.policy') }}" class="hover:underline">Privacy Policy</a> &bull; <a href="{{ route('terms.show') }}" class="hover:underline">Terms</a>
    </footer>
</body>
</html>
