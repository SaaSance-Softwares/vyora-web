@extends('layouts.admin')

@section('title', 'Returns & Exchanges')
@section('header', 'Returns & Exchanges')

@section('content')
<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Returns & Exchanges (RMA)</h1>
            <p class="text-sm text-gray-500 mt-0.5">Review return reasons, track pickup & receipt milestones, and manage refunds or size exchanges.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.returns.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export CSV
            </a>
            <a href="{{ route('admin.returns.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Create Request
            </a>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Requests</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_requests'] ?? 0) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">+{{ number_format($kpis['today_requests'] ?? 0) }} requested today</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Needs Action</p>
                <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($kpis['action_required'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">{{ $stats['pending'] ?? 0 }} pending · {{ $stats['approved'] ?? 0 }} approved</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Returns vs Exchanges</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['return_count'] ?? 0) }} <span class="text-sm font-semibold text-gray-400">/ {{ number_format($kpis['exchange_count'] ?? 0) }}</span></p>
                <p class="text-xs text-blue-600 font-semibold mt-1">{{ $stats['received'] ?? 0 }} received at warehouse</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Completed Refunds</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['total_refunded'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">₹{{ number_format($kpis['total_fees'] ?? 0) }} fees deducted</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== STATUS TABS ===== --}}
    @php
        $statConfig = [
            'all'       => ['label' => 'All Requests', 'dot' => 'bg-gray-900'],
            'pending'   => ['label' => 'Pending',      'dot' => 'bg-amber-500'],
            'approved'  => ['label' => 'Approved',     'dot' => 'bg-blue-500'],
            'received'  => ['label' => 'Received',     'dot' => 'bg-indigo-500'],
            'completed' => ['label' => 'Completed',    'dot' => 'bg-emerald-500'],
            'rejected'  => ['label' => 'Rejected',     'dot' => 'bg-rose-500'],
        ];
        $activeStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($statConfig as $key => $cfg)
            @php $isActive = $activeStatus === $key; @endphp
            <a href="{{ route('admin.returns.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border {{ $isActive ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $cfg['dot'] }}"></span>
                <span>{{ $cfg['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $stats[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ===== SEARCH & MULTI-FILTER BAR ===== --}}
    <form method="GET" action="{{ route('admin.returns.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            {{-- Search --}}
            <div class="md:col-span-5 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Order #, RMA UUID, customer name, email, reason..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            {{-- Type --}}
            <div class="md:col-span-2">
                <select name="type" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Types</option>
                    <option value="return" {{ request('type') === 'return' ? 'selected' : '' }}>Return (Refund)</option>
                    <option value="exchange" {{ request('type') === 'exchange' ? 'selected' : '' }}>Exchange</option>
                </select>
            </div>

            {{-- Date From --}}
            <div class="md:col-span-2">
                <input type="date" name="date_from" value="{{ request('date_from') }}" title="From Date"
                    class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>

            {{-- Date To --}}
            <div class="md:col-span-2">
                <input type="date" name="date_to" value="{{ request('date_to') }}" title="To Date"
                    class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>

            {{-- Actions --}}
            <div class="md:col-span-1 flex items-center justify-end gap-2">
                <button type="submit" class="w-full px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">
                    Filter
                </button>
            </div>
        </div>
        @if(request()->except('page', 'status') || request('status', 'all') !== 'all')
            <div class="mt-3 pt-3 border-t border-gray-100 flex justify-end">
                <a href="{{ route('admin.returns.index') }}" class="text-xs font-bold text-gray-500 hover:text-gray-900">
                    Reset all filters
                </a>
            </div>
        @endif
    </form>

    {{-- ===== RETURNS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">RMA & Order</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Items & Reason</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Type & Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Refund & Fees</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Timeline</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($returns as $req)
                        @php
                            $sColors = [
                                'pending'   => 'bg-amber-100 text-amber-800',
                                'approved'  => 'bg-blue-100 text-blue-800',
                                'rejected'  => 'bg-rose-100 text-rose-800',
                                'received'  => 'bg-indigo-100 text-indigo-800',
                                'completed' => 'bg-emerald-100 text-emerald-800',
                            ];
                            $statusClass = $sColors[$req->status] ?? 'bg-gray-100 text-gray-700';
                            $totalQty = $req->items->sum('quantity');
                            $customerName = $req->user?->name ?? $req->order?->shippingAddress?->name ?? 'Guest';
                            $customerEmail = $req->user?->email ?? $req->order?->shippingAddress?->email;
                            $customerPhone = $req->user?->phone ?? $req->order?->shippingAddress?->phone;
                        @endphp

                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            {{-- RMA & Order --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2">
                                    @if($req->order)
                                        <a href="{{ route('admin.orders.show', $req->order) }}" class="font-mono text-sm font-black text-gray-900 hover:text-indigo-600 transition-colors">
                                            {{ $req->order->order_number }}
                                        </a>
                                    @else
                                        <span class="font-mono text-sm font-black text-gray-500">N/A</span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-gray-400 mt-1" title="{{ $req->uuid }}">
                                    RMA #{{ strtoupper(Str::limit($req->uuid, 8, '')) }}
                                </div>
                                <div class="text-[11px] text-gray-400 mt-0.5">
                                    {{ $req->created_at->format('d M Y, h:i A') }}
                                </div>
                            </td>

                            {{-- Customer --}}
                            <td class="py-4 px-4">
                                <div class="font-bold text-gray-900 text-sm">{{ $customerName }}</div>
                                @if($customerPhone)
                                    <div class="text-xs text-gray-600 font-medium mt-0.5">{{ $customerPhone }}</div>
                                @endif
                                @if($customerEmail)
                                    <div class="text-xs text-gray-400 truncate max-w-[180px]" title="{{ $customerEmail }}">{{ $customerEmail }}</div>
                                @endif
                            </td>

                            {{-- Items & Reason --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex -space-x-2 shrink-0">
                                        @foreach($req->items->take(3) as $item)
                                            @php
                                                $prod = $item->orderItem?->product;
                                                $img = $prod?->images?->where('is_primary', true)->first()?->url
                                                    ?? $prod?->images?->first()?->url
                                                    ?? $prod?->image_url
                                                    ?? $item->orderItem?->image_url;
                                                $pName = $item->orderItem?->product_name ?: ($prod?->name ?? 'Item');
                                            @endphp
                                            <div class="w-9 h-11 rounded-lg border-2 border-white overflow-hidden bg-gray-100 shadow-sm shrink-0" title="{{ $pName }}">
                                                @if($img)
                                                    <img src="{{ $img }}" alt="{{ $pName }}" class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-gray-800">
                                            {{ $req->items_count }} {{ Str::plural('line', $req->items_count) }} · {{ $totalQty }} {{ Str::plural('unit', $totalQty) }}
                                        </div>
                                        @if($req->reason)
                                            <div class="text-[11px] text-gray-500 truncate max-w-[200px] mt-0.5" title="{{ $req->reason }}">
                                                {{ $req->reason }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Type & Status --}}
                            <td class="py-4 px-4">
                                <div class="flex flex-col items-start gap-1.5">
                                    @if($req->type === 'return')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase tracking-wider">
                                            Return
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 uppercase tracking-wider">
                                            Exchange
                                        </span>
                                    @endif

                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $statusClass }}">
                                        {{ $req->status }}
                                    </span>
                                </div>
                            </td>

                            {{-- Refund & Fees --}}
                            <td class="py-4 px-4">
                                <div class="text-sm font-black text-emerald-700">₹{{ number_format($req->refund_amount, 2) }}</div>
                                @if($req->fee_deducted > 0)
                                    <div class="text-[11px] text-rose-600 font-medium mt-0.5">Fee: ₹{{ number_format($req->fee_deducted, 2) }}</div>
                                @endif
                                @if($req->payment_status)
                                    <div class="text-[10px] text-gray-500 mt-0.5 uppercase font-semibold">
                                        Fee Pay: {{ $req->payment_status }}
                                    </div>
                                @endif
                            </td>

                            {{-- Timeline --}}
                            <td class="py-4 px-4 text-[11px] text-gray-500 space-y-0.5">
                                <div>Requested: <span class="font-semibold text-gray-700">{{ $req->created_at->diffForHumans() }}</span></div>
                                @if($req->approved_at)
                                    <div>Approved: <span class="font-semibold text-blue-700">{{ $req->approved_at->format('d M, h:i A') }}</span></div>
                                @endif
                                @if($req->received_at)
                                    <div>Received: <span class="font-semibold text-indigo-700">{{ $req->received_at->format('d M, h:i A') }}</span></div>
                                @endif
                                @if($req->completed_at)
                                    <div>Completed: <span class="font-semibold text-emerald-700">{{ $req->completed_at->format('d M, h:i A') }}</span></div>
                                @endif
                                @if($req->rejected_at)
                                    <div>Rejected: <span class="font-semibold text-rose-700">{{ $req->rejected_at->format('d M, h:i A') }}</span></div>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="openRow = (openRow === {{ $req->id }} ? null : {{ $req->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        <span x-text="openRow === {{ $req->id }} ? 'Hide' : 'Preview'"></span>
                                    </button>
                                    <a href="{{ route('admin.returns.show', $req->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Review
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        {{-- ===== EXPANDABLE SNAPSHOT ROW ===== --}}
                        <tr x-show="openRow === {{ $req->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="7" class="p-5">
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                                    {{-- Requested Items --}}
                                    <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl p-4">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Requested Items ({{ $totalQty }} units)</h4>
                                        <div class="divide-y divide-gray-100">
                                            @foreach($req->items as $item)
                                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-gray-900">{{ $item->orderItem?->product_name ?: ($item->orderItem?->product?->name ?? 'Product') }}</div>
                                                        <div class="text-gray-400 mt-0.5">
                                                            @if($item->orderItem?->sku?->sku_code) SKU: {{ $item->orderItem->sku->sku_code }} · @endif
                                                            Qty: {{ $item->quantity }} × ₹{{ number_format($item->orderItem?->price ?? 0, 2) }}
                                                            @if($item->exchangeVariant)
                                                                <span class="text-blue-600 font-semibold ml-1">→ Exchange SKU: {{ $item->exchangeVariant->sku_code ?? '#'.$item->exchange_variant_id }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="font-bold text-gray-900 shrink-0">₹{{ number_format(($item->orderItem?->price ?? 0) * $item->quantity, 2) }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Reason, Comments & Payment --}}
                                    <div class="bg-white border border-gray-200 rounded-xl p-4 space-y-3 text-xs">
                                        <div>
                                            <h4 class="font-bold uppercase tracking-wider text-gray-500 mb-1">Return Reason</h4>
                                            <p class="font-semibold text-gray-900">{{ $req->reason ?: 'No reason provided' }}</p>
                                            @if($req->comments)
                                                <p class="text-gray-600 mt-1 whitespace-pre-line">{{ $req->comments }}</p>
                                            @endif
                                        </div>

                                        @if($req->payment_id || $req->payment_status)
                                            <div class="pt-2 border-t border-gray-100">
                                                <h4 class="font-bold uppercase tracking-wider text-gray-500 mb-1">Fee Payment</h4>
                                                <p class="text-gray-700">Status: <span class="font-bold uppercase">{{ $req->payment_status ?? 'N/A' }}</span></p>
                                                @if($req->payment_id)
                                                    <p class="text-gray-500 font-mono mt-0.5 truncate" title="{{ $req->payment_id }}">ID: {{ $req->payment_id }}</p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                                    </svg>
                                    <p class="font-semibold text-gray-500">No return or exchange requests found</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.returns.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($returns->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $returns->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
