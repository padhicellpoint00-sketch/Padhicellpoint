@php
    $storeName = $company->name ?? 'Padhi Cell Point';
@endphp
@include('storefront.partials.seo-head', [
    'seoTitle' => "Privacy Policy — {$storeName}",
    'seoDescription' => "How {$storeName} collects, stores, and protects your order, repair ticket, sell request, and account data.",
])
<body class="bg-white text-[#0F1111] antialiased min-h-screen flex flex-col">
    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 bg-[#F7F9FA] py-6 sm:py-10">
        <div class="max-w-3xl mx-auto px-4">
            <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-8 space-y-5">
                <div class="border-b border-gray-200 pb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Legal &amp; Compliance</span>
                    <h1 class="font-display text-2xl font-bold text-[#0F1111] mt-1">Privacy Policy</h1>
                    <p class="text-xs text-[#565959] mt-1">Last updated: {{ date('F Y') }} &bull; {{ $storeName }}</p>
                </div>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">1. Information We Collect</h2>
                    <p class="text-[#374151]">When you browse {{ $storeName }}, create a customer account, place an order, submit a sell request, or book a mobile repair, we collect your name, mobile number, delivery address, device details, and optional email address solely to fulfil your order or service request.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">2. How We Use Your Data</h2>
                    <p class="text-[#374151]">Your details are used to confirm store orders, generate GST invoices, provide repair ticket tracking updates, send WhatsApp/phone order confirmations, and display your saved purchase/service history in your Customer Account.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">3. Cookies &amp; Analytics</h2>
                    <p class="text-[#374151]">We use essential session cookies to keep your shopping cart and customer login working securely, along with lightweight privacy-safe analytics to measure page speed and conversion performance. You can choose Essential Only anytime using our cookie banner.</p>
                </section>

                <section class="space-y-2 text-xs sm:text-sm text-[#0F1111] leading-relaxed">
                    <h2 class="font-bold text-base">4. Data Security &amp; Contact</h2>
                    <p class="text-[#374151]">All web traffic is encrypted over HTTPS/TLS and passwords are stored as secure hashes. For data correction or deletion requests, reach us on {{ $company->phone ?? '+91 98273 75875' }} or {{ $company->email ?? 'padhicellpoint00@gmail.com' }}.</p>
                </section>

                <div class="pt-3 border-t border-gray-100 flex flex-wrap gap-3 text-xs">
                    <a href="{{ route('terms.show') }}" class="font-semibold text-[#007185] hover:underline">Read Terms &amp; Conditions &rarr;</a>
                    <a href="{{ route('shop.index') }}" class="font-semibold text-[#0F1111] hover:underline">Back to Storefront</a>
                </div>
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')
</body>
</html>
