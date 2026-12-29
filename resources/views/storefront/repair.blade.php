<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Book Mobile Repair Online — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    @php
        $selectedIssue = old('issue_type', request('issue', 'Display & Glass Repair'));
    @endphp

    <main class="flex-1 max-w-6xl mx-auto w-full px-3 sm:px-4 py-6 space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Repair Booking Form -->
            <form method="POST" action="{{ route('shop.repair.store') }}" class="lg:col-span-8 bg-white border border-gray-200 rounded-xl p-5 sm:p-6 space-y-5">
                @csrf

                <div class="border-b border-gray-200 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">30-Minute Certified Service Lab</span>
                        <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Book Mobile Repair Online</h1>
                        <p class="text-xs text-[#565959] mt-0.5">Receive a live Repair Ticket Number immediately to track your repair progress.</p>
                    </div>
                    <a href="{{ route('shop.repair.track') }}" class="text-xs font-bold text-[#007185] hover:underline">
                        Track Existing Ticket &rarr;
                    </a>
                </div>

                @php $cust = auth('customer')->user(); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Your Name *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $cust?->name) }}" required placeholder="Enter your name" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('customer_name') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Mobile Number *</label>
                        <input type="tel" name="customer_phone" value="{{ old('customer_phone', $cust?->phone) }}" required placeholder="10-digit mobile number" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('customer_phone') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Device Brand *</label>
                        <select name="brand" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            @foreach($brands as $b)
                                <option value="{{ $b->name }}" @selected(old('brand') === $b->name)>{{ $b->name }}</option>
                            @endforeach
                            <option value="Other">Other Brand</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Device Model *</label>
                        <input type="text" name="model" value="{{ old('model') }}" required placeholder="e.g. iPhone 14 Pro / S23" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                        @error('model') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Issue Category *</label>
                        <select name="issue_type" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="Display & Glass Repair" @selected($selectedIssue === 'Display & Glass Repair')>Display &amp; Glass Repair (From ₹1,499)</option>
                            <option value="Battery Health Restoration" @selected($selectedIssue === 'Battery Health Restoration')>Battery Replacement (From ₹999)</option>
                            <option value="Charging Port & Mic" @selected($selectedIssue === 'Charging Port & Mic')>Charging Port &amp; Mic (From ₹699)</option>
                            <option value="Water Damage & IC Repair" @selected($selectedIssue === 'Water Damage & IC Repair')>Water Damage &amp; Motherboard (Free Check)</option>
                            <option value="Software & Speaker Issue" @selected($selectedIssue === 'Software & Speaker Issue')>Software / Speaker / Camera</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Service Center Branch {{ $branches->isNotEmpty() ? '*' : '(Optional)' }}</label>
                        <select name="branch_id" {{ $branches->isNotEmpty() ? 'required' : '' }} class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            @forelse($branches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }} ({{ $br->city }})</option>
                            @empty
                                <option value="">{{ $company->name ?? 'Padhi Cell Point' }} Service Desk</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Service Option *</label>
                        <select name="service_mode" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="walk_in_30min">Walk-In 30-Min Express Service</option>
                            <option value="pickup_request">Request Doorstep Pickup &amp; Drop</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Warranty Status</label>
                        <select name="warranty_status" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white">
                            <option value="out_of_warranty">Out of Warranty (Standard)</option>
                            <option value="under_store_warranty">Under Store Warranty</option>
                            <option value="under_brand_warranty">Under Brand Warranty</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0F1111] mb-1">Describe the Problem *</label>
                    <textarea name="reported_problem" rows="3" required placeholder="e.g. Screen cracked on bottom corner, touch still works, or battery draining fast..." class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">{{ old('reported_problem') }}</textarea>
                    @error('reported_problem') <span class="text-[11px] text-[#CC0C39]">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn-amz-yellow w-full sm:w-auto px-8 py-2.5 text-sm font-bold cursor-pointer">
                    Confirm Repair Booking
                </button>
            </form>

            <!-- Right: Service Guarantees & Quick Track -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white border border-gray-200 rounded-xl p-5 space-y-3">
                    <h2 class="font-bold text-sm text-[#0F1111]">Why Repair With {{ $company->name ?? 'Us' }}?</h2>
                    <ul class="space-y-2 text-xs text-[#565959]">
                        <li class="flex items-start gap-2"><span class="text-[#007600] font-bold">✓</span> <span>30-minute express repair for screen &amp; battery</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#007600] font-bold">✓</span> <span>90-day service warranty on OEM parts</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#007600] font-bold">✓</span> <span>Transparent estimate before work starts</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#007600] font-bold">✓</span> <span>Real-time online ticket tracking</span></li>
                    </ul>
                </div>

                <form method="GET" action="{{ route('shop.repair.track') }}" class="bg-white border border-gray-200 rounded-xl p-5 space-y-3">
                    <h3 class="font-bold text-sm text-[#0F1111]">Track Existing Repair</h3>
                    <input type="text" name="job_number" placeholder="Ticket # (e.g. REP-20261227-001)" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg">
                    <button type="submit" class="btn-amz-orange w-full py-2 text-xs font-bold cursor-pointer">
                        Track Status
                    </button>
                </form>
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
