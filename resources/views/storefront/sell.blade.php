<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Sell Old Phone Online — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main
        class="flex-1 max-w-6xl mx-auto w-full px-3 sm:px-4 py-6 space-y-6"
        x-data="{
            brand: '{{ old('old_brand', 'Apple') }}',
            screen: '{{ old('condition_screen', 'Flawless') }}',
            battery: '{{ old('condition_battery', 'Healthy') }}',
            body: '{{ old('condition_body', 'Like New') }}',
            func: '{{ old('functional_status', 'Fully Functional') }}',
            acc: '{{ old('accessories_received', 'Box & Charger') }}',
            get estimate() {
                const baseByBrand = {
                    'Apple': 34000,
                    'Samsung': 24000,
                    'OnePlus': 19000,
                    'Google Pixel': 18000,
                    'Vivo': 14000,
                    'Xiaomi Redmi': 11000,
                    'Realme': 10500,
                    'Nothing': 13500
                };
                let val = baseByBrand[this.brand] || 12000;
                if (this.screen === 'Minor Scratches') val *= 0.85;
                if (this.screen === 'Cracked') val *= 0.55;
                if (this.battery === 'Moderate') val *= 0.92;
                if (this.battery === 'Poor') val *= 0.80;
                if (this.body === 'Scratches') val *= 0.92;
                if (this.body === 'Dented') val *= 0.78;
                if (this.func === 'Minor Issues') val *= 0.75;
                if (this.func === 'Major Defect') val *= 0.45;
                if (this.acc === 'Box & Charger') val += 1500;
                if (this.acc === 'Charger Only') val += 600;
                return Math.max(1500, Math.round(val / 100) * 100);
            },
            formatRs(v) {
                return Number(v).toLocaleString('en-IN');
            }
        }"
    >
        @if($submittedExchange)
            <div class="bg-white border-2 border-[#007600] rounded-xl p-5 sm:p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#007600]">Sell Request Submitted &bull; #EX-{{ $submittedExchange['id'] }}</span>
                    <span class="text-xs text-[#565959]">Visible in Store Exchange Desk</span>
                </div>
                <h2 class="font-display font-bold text-lg sm:text-xl text-[#0F1111]">
                    Thank you, {{ $submittedExchange['customer_name'] }}! We received your request for {{ $submittedExchange['device'] }}.
                </h2>
                <p class="text-xs sm:text-sm text-[#565959]">
                    Estimated Online Valuation: <strong class="text-[#0F1111]">₹{{ number_format($submittedExchange['estimated_value'], 0) }}</strong> (final payout confirmed after 5-minute check at <strong>{{ $submittedExchange['branch_name'] }}</strong>).
                </p>
                <div class="flex flex-wrap gap-2.5 pt-1">
                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode("Hello, I submitted Online Sell Request #EX-{$submittedExchange['id']} for {$submittedExchange['device']} (Est: Rs " . number_format($submittedExchange['estimated_value'], 0) . "). Phone: {$submittedExchange['customer_phone']}") }}" target="_blank" rel="noopener" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                        Confirm Pickup / Visit on WhatsApp
                    </a>
                    <a href="{{ route('shop.index') }}" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-[#F0F2F2] text-xs font-semibold">
                        Browse New Mobiles
                    </a>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Form -->
            <form method="POST" action="{{ route('shop.sell.store') }}" class="lg:col-span-8 bg-white border border-gray-200 rounded-xl p-5 sm:p-6 space-y-5">
                @csrf
                <input type="hidden" name="estimated_value" :value="estimate">

                <div class="border-b border-gray-200 pb-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Instant Buyback &amp; Exchange</span>
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Sell Your Old Smartphone Online</h1>
                    <p class="text-xs text-[#565959] mt-0.5">Get an instant online quote and lock in up to ₹15,000 exchange bonus.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Your Name *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" required placeholder="e.g. Priya Nair" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('customer_name') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Mobile Number *</label>
                        <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" required placeholder="+91 98XXXXXXXX" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('customer_phone') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Brand *</label>
                        <select name="old_brand" x-model="brand" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:border-[#007185]">
                            @foreach($brands as $b)
                                <option value="{{ $b->name }}">{{ $b->name }}</option>
                            @endforeach
                            <option value="Other">Other Brand</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Model &amp; Storage *</label>
                        <input type="text" name="old_model" value="{{ old('old_model') }}" required placeholder="e.g. iPhone 14 128GB" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('old_model') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">IMEI Number (Optional)</label>
                        <input type="text" name="imei1" value="{{ old('imei1') }}" maxlength="25" placeholder="Dial *#06#" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                </div>

                <!-- Condition Diagnostics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Screen Condition</label>
                        <select name="condition_screen" x-model="screen" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Flawless">Flawless (No scratches)</option>
                            <option value="Minor Scratches">Minor Scratches</option>
                            <option value="Cracked">Cracked / Broken Glass</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Battery Health</label>
                        <select name="condition_battery" x-model="battery" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Healthy">Healthy (85%+)</option>
                            <option value="Moderate">Moderate (75–84%)</option>
                            <option value="Poor">Poor (Needs service)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Body / Frame Condition</label>
                        <select name="condition_body" x-model="body" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Like New">Like New</option>
                            <option value="Scratches">Light Scratches</option>
                            <option value="Dented">Dents / Wear</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Functional Status</label>
                        <select name="functional_status" x-model="func" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Fully Functional">Fully Functional</option>
                            <option value="Minor Issues">Minor Issues (Mic/Button)</option>
                            <option value="Major Defect">Major Defect / Dead</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Available Accessories</label>
                        <select name="accessories_received" x-model="acc" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Box & Charger">Original Box &amp; Charger</option>
                            <option value="Charger Only">Charger Only</option>
                            <option value="Phone Only">Phone Only</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Preferred Store Branch *</label>
                        <select name="branch_id" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            @foreach($branches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }} ({{ $br->city }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0F1111] mb-1">Additional Notes (Optional)</label>
                    <textarea name="notes" rows="2" placeholder="Purchase date, warranty status, doorstep pickup preference..." class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="btn-amz-orange w-full sm:w-auto px-8 py-2.5 text-sm font-bold cursor-pointer">
                    Submit Sell Request
                </button>
            </form>

            <!-- Right Live Valuation Box -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-4 lg:sticky lg:top-28">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#007185]">Live Online Estimate</span>
                        <div class="text-3xl font-extrabold text-[#B12704] mt-1">
                            ₹<span x-text="formatRs(estimate)"></span>
                        </div>
                        <p class="text-[11px] text-[#565959] mt-1">
                            Subject to quick 5-minute physical &amp; IMEI verification in-store or at pickup.
                        </p>
                    </div>

                    <div class="border-t border-gray-200 pt-3 space-y-2 text-xs text-[#0F1111]">
                        <div class="flex items-center gap-2"><span class="text-[#007600] font-bold">✓</span> Instant Cash / UPI / Store Credit</div>
                        <div class="flex items-center gap-2"><span class="text-[#007600] font-bold">✓</span> Safe Data Wipe Certificate</div>
                        <div class="flex items-center gap-2"><span class="text-[#007600] font-bold">✓</span> Up to ₹15,000 Extra Exchange Bonus</div>
                    </div>

                    <a href="https://wa.me/{{ $waPhone }}?text=Hello,%20I%20want%20to%20sell%20my%20old%20phone%20and%20get%20an%20instant%20quote." target="_blank" rel="noopener" class="btn-amz-yellow block w-full py-2 text-xs font-bold text-center">
                        Chat for Valuation on WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
