<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Certified Used &amp; Refurbished Mobiles — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-7xl mx-auto w-full px-3 sm:px-4 py-6 space-y-5">
        <div class="bg-white border border-gray-200 rounded-xl p-4 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-200 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Quality-Tested Pre-Owned</span>
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Certified Used &amp; Refurbished Mobiles</h1>
                    <p class="text-xs text-[#565959] mt-0.5">Every device passes 32-point diagnostics, IMEI check &amp; comes with store warranty.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('shop.sell') }}" class="btn-amz-orange px-4 py-2 text-xs font-bold">Sell Your Old Phone</a>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('shop.used') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
                <input type="text" name="brand" value="{{ request('brand') }}" placeholder="Filter brand (Apple, Samsung...)" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white">
                <select name="grading" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white font-semibold">
                    <option value="">All Grades</option>
                    <option value="A_flawless" @selected(request('grading') === 'A_flawless')>Grade A · Like New</option>
                    <option value="B_good" @selected(request('grading') === 'B_good')>Grade B · Very Good</option>
                    <option value="C_fair" @selected(request('grading') === 'C_fair')>Grade C · Good Value</option>
                </select>
                <button type="submit" class="btn-amz-yellow px-4 py-1.5 font-bold cursor-pointer">Apply</button>
                @if(request('brand') || request('grading'))
                    <a href="{{ route('shop.used') }}" class="text-[#CC0C39] font-semibold hover:underline">Clear</a>
                @endif
            </form>

            <!-- Used Devices Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @forelse($devices as $used)
                    <div class="amz-card p-3 sm:p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-1 mb-2">
                                <span class="text-[10px] font-bold uppercase text-[#007185]">{{ $used->brand }}</span>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-emerald-50 text-[#007600] border border-emerald-200">
                                    {{ $catalog->gradeLabel($used->grading) }}
                                </span>
                            </div>
                            <div class="h-36 sm:h-40 flex items-center justify-center bg-white rounded p-2 mb-2.5">
                                <img src="{{ $catalog->imageForUsedDevice($used) }}" alt="{{ $used->brand }} {{ $used->model }}" class="max-h-full w-auto object-contain" loading="lazy">
                            </div>
                            <h2 class="text-xs sm:text-sm font-semibold text-[#0F1111] line-clamp-2">{{ $used->brand }} {{ $used->model }}</h2>
                            <div class="text-lg font-bold text-[#0F1111] mt-1">₹{{ number_format($used->expected_selling_price, 0) }}</div>
                            <div class="text-[11px] text-[#007600] font-semibold">Verified In Stock &bull; {{ ucfirst(str_replace('_', ' ', $used->status)) }}</div>
                            <div class="text-[11px] text-[#565959] mt-0.5">{{ $used->branch->name ?? 'Store Hub' }}</div>
                            @if($used->notes)
                                <p class="text-[11px] text-[#565959] mt-1 line-clamp-2">{{ $used->notes }}</p>
                            @endif
                        </div>

                        <div class="pt-3 mt-2">
                            <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode("Hello " . ($company->name ?? 'Padhi Cell Point') . ", I want to buy the Certified Used {$used->brand} {$used->model} (Grade: {$used->grading}, Price: Rs " . number_format($used->expected_selling_price, 0) . ").") }}" target="_blank" rel="noopener" class="btn-amz-yellow block w-full py-2 text-xs font-bold text-center">
                                Reserve / Buy on WhatsApp
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-10 text-center text-xs text-[#565959]">
                        No certified used phones matched your filter.
                    </div>
                @endforelse
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
