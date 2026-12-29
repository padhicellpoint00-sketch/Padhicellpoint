@php
    $storeName = $company->name ?? 'Padhi Cell Point';
@endphp
@include('storefront.partials.seo-head', [
    'seoTitle' => "Terms & Conditions — {$storeName}",
    'seoDescription' => "Store terms of use, order approval, pricing, warranty, repair service, and used-device trade-in policies at {$storeName}.",
])
<body class="bg-white text-[#0F1111] antialiased min-h-screen flex flex-col">
    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 bg-[#F7F9FA] py-6 sm:py-10">
        <div class="max-w-3xl mx-auto px-4">
            <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-8 space-y-5">
                <div class="border-b border-gray-200 pb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Store Policies</span>
                    <h1 class="font-display text-2xl font-bold text-[#0F1111] mt-1">Terms &amp; Conditions</h1>
                    <p class="text-xs text-[#565959] mt-1">Effective: {{ date('F Y') }} &bull; {{ $storeName }}</p>
                </div>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">1. Orders, Pricing &amp; Admin Confirmation</h2>
                    <p class="text-[#374151]">All product prices are displayed in Indian Rupees (INR) inclusive of applicable GST unless stated otherwise. Online orders are verified and approved by our store desk against live inventory before dispatch or pickup.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">2. Mobile Repairs &amp; Warranty</h2>
                    <p class="text-[#374151]">Final repair estimates are confirmed after technician inspection. Please back up personal data prior to submitting a device for repair or battery/display service. Genuine replacement parts carry stated store warranty coverage.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">3. Selling / Trading Old Phones</h2>
                    <p class="text-[#374151]">Online sell estimates depend on accurate condition details and valid ownership/ID verification at pickup or store counter. Final payout is confirmed after physical inspection.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">4. Fair Usage &amp; Support</h2>
                    <p class="text-[#374151]">Automated scraping, fake bookings, and spam submissions are strictly prohibited. For assistance, contact {{ $storeName }} on {{ $company->phone ?? '+91 98273 75875' }}.</p>
                </section>

                <div class="pt-3 border-t border-gray-100 flex flex-wrap gap-3 text-xs">
                    <a href="{{ route('privacy.policy') }}" class="font-semibold text-[#007185] hover:underline">Read Privacy Policy &rarr;</a>
                    <a href="{{ route('shop.index') }}" class="font-semibold text-[#0F1111] hover:underline">Back to Storefront</a>
                </div>
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')
</body>
</html>
