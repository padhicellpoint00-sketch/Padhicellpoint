@extends('layouts.app')

@section('title', 'Online Customer Orders - Padhi Cell Point ERP')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-200">
        <div>
            <h1 class="text-base font-bold text-slate-900 tracking-tight">Online Store Orders (Admin Approval)</h1>
            <p class="text-xs text-slate-500">Every customer order placed on the storefront appears here for approval, stock deduction, and billing</p>
        </div>
        <a href="{{ route('shop.index') }}" target="_blank" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-white text-xs font-medium self-start">
            Open Storefront &rarr;
        </a>
    </div>

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded text-xs font-medium">
            {{ session('error') }}
        </div>
    @endif

    <!-- Status Filter Tabs -->
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <a href="{{ route('orders.index') }}" class="px-3 py-1.5 rounded font-semibold transition {{ !$status ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            All ({{ $counts['all'] }})
        </a>
        <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded font-semibold transition {{ $status === 'pending' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-200 text-amber-700 hover:bg-amber-50' }}">
            Pending Approval ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('orders.index', ['status' => 'approved']) }}" class="px-3 py-1.5 rounded font-semibold transition {{ $status === 'approved' ? 'bg-sky-600 text-white' : 'bg-white border border-slate-200 text-sky-700 hover:bg-sky-50' }}">
            Confirmed ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('orders.index', ['status' => 'completed']) }}" class="px-3 py-1.5 rounded font-semibold transition {{ $status === 'completed' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-emerald-700 hover:bg-emerald-50' }}">
            Billed &amp; Completed ({{ $counts['completed'] }})
        </a>
        <a href="{{ route('orders.index', ['status' => 'cancelled']) }}" class="px-3 py-1.5 rounded font-semibold transition {{ $status === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-rose-700 hover:bg-rose-50' }}">
            Cancelled ({{ $counts['cancelled'] }})
        </a>
    </div>

    <!-- Search -->
    <form method="GET" action="{{ route('orders.index') }}" class="bg-white p-2.5 rounded border border-slate-200 flex items-center gap-2 text-xs">
        @if($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <input type="text" name="search" value="{{ $search }}" placeholder="Search Order #, Customer Name, Phone, City..." class="flex-1 px-2.5 py-1.5 rounded bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:border-indigo-500">
        <button type="submit" class="px-3 py-1.5 rounded bg-indigo-600 text-white font-semibold hover:bg-indigo-500">Search</button>
        @if($search || $status)
            <a href="{{ route('orders.index') }}" class="px-2.5 py-1.5 rounded bg-slate-100 text-slate-600 hover:bg-slate-200">Reset</a>
        @endif
    </form>

    <!-- Orders List -->
    <div class="space-y-3">
        @forelse($orders as $order)
            @php
                $badgeClass = match ($order->status) {
                    'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                    'approved' => 'bg-sky-100 text-sky-800 border-sky-200',
                    'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                };
                $waDigits = preg_replace('/[^0-9]/', '', $order->customer_phone);
                $waCust = str_starts_with($waDigits, '91') ? $waDigits : '91' . $waDigits;
            @endphp
            <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm text-xs space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                            {{ $order->order_number }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                            {{ $order->statusLabel() }}
                        </span>
                        <span class="text-slate-400">
                            {{ $order->created_at?->format('d M Y, h:i A') }}
                        </span>
                    </div>
                    <div class="text-base font-extrabold text-slate-900">
                        ₹{{ number_format((float) $order->subtotal, 2) }}
                        <span class="text-[11px] font-normal uppercase text-slate-500">({{ str_replace('_', ' ', $order->payment_method) }})</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Customer Info -->
                    <div class="md:col-span-4 space-y-1">
                        <div class="font-bold text-slate-900 text-sm">{{ $order->customer_name }}</div>
                        <div class="flex items-center gap-2">
                            <a href="tel:{{ $order->customer_phone }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $order->customer_phone }}</a>
                            <a href="https://wa.me/{{ $waCust }}?text={{ urlencode("Hello {$order->customer_name}, regarding your Padhi Cell Point order {$order->order_number}...") }}" target="_blank" class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">
                                WhatsApp
                            </a>
                        </div>
                        <div class="text-slate-600 leading-relaxed">
                            {{ $order->address }}, {{ $order->city }} - {{ $order->pincode }}
                        </div>
                    </div>

                    <!-- Ordered Items -->
                    <div class="md:col-span-5 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ordered Products</div>
                        @foreach(($order->items ?? []) as $item)
                            <div class="flex items-center justify-between gap-2 bg-slate-50 px-2.5 py-1.5 rounded border border-slate-100">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $item['name'] ?? 'Product' }}</div>
                                    @if(!empty($item['variant']))
                                        <div class="text-[10px] text-slate-500">{{ $item['variant'] }}</div>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-bold text-slate-900">&times;{{ $item['quantity'] ?? 1 }}</div>
                                    <div class="text-[10px] text-slate-500">₹{{ number_format((float) ($item['line_total'] ?? 0), 0) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Admin Approval Actions -->
                    <div class="md:col-span-3 flex flex-col justify-between gap-2 border-t md:border-t-0 md:border-l border-slate-100 pt-2 md:pt-0 md:pl-3">
                        @if($order->sale_id)
                            <a href="{{ route('sales.show', $order->sale_id) }}" class="w-full py-2 px-3 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-center transition">
                                View GST Invoice &rarr;
                            </a>
                        @elseif($order->status !== 'cancelled')
                            <form method="POST" action="{{ route('orders.approve', $order->id) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="action" value="approve_and_bill">
                                <button type="submit" class="w-full py-2 px-3 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition shadow-sm">
                                    ✓ Approve &amp; Generate Bill
                                </button>
                            </form>

                            <div class="flex items-center gap-1.5">
                                @if($order->status === 'pending')
                                    <form method="POST" action="{{ route('orders.approve', $order->id) }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="action" value="confirm_only">
                                        <button type="submit" class="w-full py-1.5 px-2 rounded bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-semibold">
                                            Confirm Only
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('orders.reject', $order->id) }}" class="flex-1" onsubmit="return confirm('Cancel this customer order?')">
                                    @csrf
                                    <button type="submit" class="w-full py-1.5 px-2 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="text-center text-rose-600 font-semibold py-2">Order Cancelled</div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg border border-slate-200 p-10 text-center text-slate-400 text-xs">
                No online store orders yet. When a customer places an order on the website, it will appear here immediately for your approval.
            </div>
        @endforelse
    </div>

    <div>
        {{ $orders->appends(request()->query())->links() }}
    </div>
</div>
@endsection
