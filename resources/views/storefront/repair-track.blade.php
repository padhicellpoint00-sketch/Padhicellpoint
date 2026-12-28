<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Track Repair Status — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 max-w-5xl mx-auto w-full px-3 sm:px-4 py-6 space-y-6">
        <!-- Search Ticket Box -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007185]">Live Service Tracker</span>
                    <h1 class="font-display font-bold text-xl sm:text-2xl text-[#0F1111]">Track Your Mobile Repair Status</h1>
                </div>
                <a href="{{ route('shop.repair') }}" class="btn-amz-yellow px-4 py-2 text-xs font-bold">+ Book New Repair</a>
            </div>

            <form method="GET" action="{{ route('shop.repair.track') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-5">
                    <input type="text" name="job_number" value="{{ $jobNumber }}" placeholder="Repair Ticket # (e.g. REP-20261227-001)" class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                </div>
                <div class="sm:col-span-5">
                    <input type="text" name="phone" value="{{ $phone }}" placeholder="Or Registered Phone Number" class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-amz-orange w-full py-2 text-sm font-bold cursor-pointer">
                        Track
                    </button>
                </div>
            </form>
        </div>

        @if($repairJob)
            @php
                $steps = [
                    'received' => 'Received',
                    'under_inspection' => 'Diagnosing',
                    'under_repair' => 'Repairing',
                    'testing' => 'Testing',
                    'ready' => 'Ready for Pickup',
                    'delivered' => 'Delivered',
                ];
                $statusIndexMap = [
                    'received' => 0,
                    'under_inspection' => 1,
                    'estimate_pending' => 1,
                    'approval_pending' => 1,
                    'approved' => 2,
                    'parts_required' => 2,
                    'under_repair' => 2,
                    'testing' => 3,
                    'ready' => 4,
                    'delivered' => 5,
                ];
                $currentStep = $statusIndexMap[$repairJob->status] ?? 0;
                $displayCost = (float) $repairJob->final_cost > 0 ? $repairJob->final_cost : $repairJob->estimated_cost;
            @endphp

            <div class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 space-y-6">
                <!-- Ticket Header -->
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 pb-4">
                    <div>
                        <div class="text-xs text-[#565959]">Ticket Number</div>
                        <div class="font-mono font-extrabold text-lg sm:text-xl text-[#0F1111]">{{ $repairJob->job_number }}</div>
                        <div class="text-sm font-semibold text-[#007185] mt-0.5">{{ $repairJob->brand }} {{ $repairJob->model }}</div>
                    </div>
                    <div class="text-left sm:text-right space-y-1">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#F0F2F2] text-[#0F1111] border border-gray-300 uppercase">
                            {{ str_replace('_', ' ', $repairJob->status) }}
                        </span>
                        <div class="text-xs text-[#565959]">Branch: <strong class="text-[#0F1111]">{{ $repairJob->branch->name ?? 'Service Center' }}</strong></div>
                    </div>
                </div>

                <!-- Step Progress Bar -->
                @if($repairJob->status !== 'cancelled')
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center">
                        @foreach(array_values($steps) as $idx => $label)
                            <div class="p-2 rounded-lg border text-[11px] font-semibold {{ $idx <= $currentStep ? 'bg-emerald-50 border-emerald-400 text-[#007600]' : 'bg-gray-50 border-gray-200 text-gray-400' }}">
                                {{ $label }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Details Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs bg-[#F7F8F8] rounded-xl p-4 border border-gray-200">
                    <div>
                        <span class="text-[#565959] block">Reported Issue</span>
                        <span class="font-semibold text-[#0F1111]">{{ $repairJob->reported_problem }}</span>
                    </div>
                    <div>
                        <span class="text-[#565959] block">Estimated / Final Cost</span>
                        <span class="font-bold text-base text-[#B12704]">
                            {{ $displayCost > 0 ? '₹' . number_format($displayCost, 0) : 'Pending Inspection' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[#565959] block">Assigned Technician</span>
                        <span class="font-semibold text-[#0F1111]">{{ $repairJob->technician->name ?? 'Assigning Technician' }}</span>
                    </div>
                </div>

                <!-- Parts & Labor Items (if added) -->
                @if($repairJob->items->count() > 0)
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#565959]">Parts &amp; Service Breakdown</h3>
                        <div class="border border-gray-200 rounded-lg divide-y divide-gray-100 text-xs">
                            @foreach($repairJob->items as $item)
                                <div class="px-3.5 py-2 flex items-center justify-between">
                                    <span>{{ $item->description }} (x{{ $item->quantity }})</span>
                                    <span class="font-bold">₹{{ number_format($item->total_amount, 0) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Status Timeline -->
                @if($repairJob->histories->count() > 0)
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#565959]">Status History</h3>
                        <div class="space-y-2">
                            @foreach($repairJob->histories as $hist)
                                <div class="flex items-start gap-3 text-xs border-l-2 border-[#007185] pl-3 py-1">
                                    <div class="flex-1">
                                        <div class="font-bold text-[#0F1111] uppercase">{{ str_replace('_', ' ', $hist->status) }}</div>
                                        @if($hist->notes)
                                            <div class="text-[#565959]">{{ $hist->notes }}</div>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#565959] shrink-0">{{ $hist->created_at->format('d M, h:i A') }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="pt-2 flex flex-wrap gap-2.5">
                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode("Hello, I am checking on Repair Ticket {$repairJob->job_number} ({$repairJob->brand} {$repairJob->model}).") }}" target="_blank" rel="noopener" class="btn-amz-yellow px-5 py-2 text-xs font-bold">
                        Ask Service Desk on WhatsApp
                    </a>
                    <a href="{{ route('shop.index') }}" class="px-4 py-2 rounded-full border border-[#D5D9D9] bg-[#F0F2F2] text-xs font-semibold">
                        Back to Store
                    </a>
                </div>
            </div>
        @elseif($searched)
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center space-y-2">
                <h2 class="text-base font-bold text-[#0F1111]">No repair ticket found</h2>
                <p class="text-xs text-[#565959]">Please double-check your Ticket Number (e.g. <code>REP-20261227-001</code>) or registered phone number.</p>
            </div>
        @endif
    </main>

    @include('storefront.partials.amz-footer')

</body>
</html>
