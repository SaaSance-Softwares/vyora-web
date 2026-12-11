@extends('layouts.admin')

@section('title', 'Abandoned Carts')
@section('header', 'Abandoned Carts')

@section('content')
<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Abandoned Carts</h1>
            <p class="text-sm text-gray-500 mt-0.5">Monitor high-intent carts left behind and track automated Email & WhatsApp recovery reminders.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.settings.cron') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Recovery Cron Setup
            </a>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Abandoned & Active Carts</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_carts'] ?? 0) }}</p>
                <p class="text-xs text-amber-600 font-semibold mt-1">{{ $stats['abandoned'] ?? 0 }} marked abandoned</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Recoverable Value</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['recoverable_value'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Total potential cart revenue</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Email Reminders Sent</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['emails_sent'] ?? 0) }}</p>
                <p class="text-xs text-blue-600 font-semibold mt-1">After 2h inactivity window</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">WhatsApp Reminders</p>
                <p class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($kpis['wa_sent'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Template: <span class="font-mono font-semibold">abandoned_cart</span></p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== STATUS TABS ===== --}}
    @php
        $tabs = [
            'all'       => ['label' => 'All Carts',        'dot' => 'bg-gray-900'],
            'abandoned' => ['label' => 'Abandoned (2h+)',  'dot' => 'bg-amber-500'],
            'active'    => ['label' => 'Active (< 2h)',    'dot' => 'bg-emerald-500'],
        ];
        $activeStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($tabs as $key => $cfg)
            @php $isActive = $activeStatus === $key; @endphp
            <a href="{{ route('admin.abandoned-carts.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border {{ $isActive ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $cfg['dot'] }}"></span>
                <span>{{ $cfg['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $stats[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ===== SEARCH & FILTER BAR ===== --}}
    <form method="GET" action="{{ route('admin.abandoned-carts.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-7 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by customer name, email, guest email, or phone..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            <div class="md:col-span-3">
                <select name="channel" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Recovery States</option>
                    <option value="email_sent" {{ request('channel') === 'email_sent' ? 'selected' : '' }}>Email Sent</option>
                    <option value="wa_sent" {{ request('channel') === 'wa_sent' ? 'selected' : '' }}>WhatsApp Sent</option>
                    <option value="pending" {{ request('channel') === 'pending' ? 'selected' : '' }}>Reminder Pending</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center justify-end gap-2">
                @if(request('search') || request('channel'))
                    <a href="{{ route('admin.abandoned-carts.index', ['status' => $activeStatus]) }}"
                       class="px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">
                        Reset
                    </a>
                @endif
                <button type="submit" class="w-full md:w-auto px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">
                    Filter
                </button>
            </div>
        </div>
    </form>

    {{-- ===== CARTS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Cart Items</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Cart Value</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Timeline</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Recovery Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($carts as $cart)
                        @php
                            $cartValue = $cart->items->sum(fn($item) => $item->price * $item->quantity);
                            $totalUnits = $cart->items->sum('quantity');
                            $firstAdded = $cart->items->min('created_at');
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-gray-900 text-sm">{{ $cart->user ? $cart->user->name : 'Guest Shopper' }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[9px] font-bold uppercase">
                                        {{ $cart->user ? 'Member' : 'Guest' }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $cart->user ? $cart->user->email : $cart->guest_email }}</div>
                                @if($cart->user && $cart->user->phone)
                                    <div class="text-xs text-gray-600 font-medium mt-0.5">{{ $cart->user->phone }}</div>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex -space-x-2 shrink-0">
                                        @foreach($cart->items->take(3) as $item)
                                            @if($item->image)
                                                <img class="w-9 h-11 rounded-lg border-2 border-white object-cover shadow-sm" src="{{ $item->image }}" alt="">
                                            @else
                                                <div class="w-9 h-11 rounded-lg border-2 border-white bg-gray-100 flex items-center justify-center text-[10px] text-gray-400">IMG</div>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="min-w-0">
                                        @php $firstCartItem = $cart->items->first(); @endphp
                                        <div class="text-xs font-semibold text-gray-800 truncate max-w-[170px]">
                                            {{ $firstCartItem?->sku?->product?->name ?? 'Cart Item' }}
                                        </div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">
                                            {{ $cart->items->count() }} {{ Str::plural('line', $cart->items->count()) }} · {{ $totalUnits }} {{ Str::plural('unit', $totalUnits) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-sm font-black text-gray-900">₹{{ number_format($cartValue, 2) }}</div>
                            </td>

                            <td class="py-4 px-4 text-xs text-gray-500 space-y-0.5">
                                <div>Added: <span class="font-semibold text-gray-700">{{ $firstAdded ? $firstAdded->format('d M, h:i A') : $cart->updated_at->format('d M, h:i A') }}</span></div>
                                <div>
                                    @if($cart->status === 'abandoned' || $cart->abandoned_email_sent_at)
                                        Abandoned: <span class="font-semibold text-amber-700">{{ $cart->abandoned_email_sent_at ? $cart->abandoned_email_sent_at->format('d M, h:i A') : $cart->updated_at->addHours(2)->format('d M, h:i A') }}</span>
                                    @else
                                        <span class="text-emerald-600 font-semibold">Active ({{ $cart->updated_at->diffForHumans() }})</span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($cart->abandoned_email_sent_at)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                                            Email Sent
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-700">
                                            Email Pending
                                        </span>
                                    @endif

                                    @if(isset($cart->whatsapp_status))
                                        @if($cart->whatsapp_status === 'sent')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                                                WA Sent
                                            </span>
                                        @elseif($cart->whatsapp_status === 'failed')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-rose-100 text-rose-800">
                                                WA Failed
                                            </span>
                                        @elseif($cart->whatsapp_status === 'no_phone')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-600">
                                                No Phone
                                            </span>
                                        @elseif($cart->whatsapp_status === 'not_configured')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800">
                                                WA Not Setup
                                            </span>
                                        @elseif($cart->whatsapp_status === 'pending')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-blue-100 text-blue-800">
                                                WA Pending
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="openRow = (openRow === {{ $cart->id }} ? null : {{ $cart->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        <span x-text="openRow === {{ $cart->id }} ? 'Hide' : 'Preview'"></span>
                                    </button>
                                    <a href="{{ route('admin.abandoned-carts.show', $cart->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Manage
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        {{-- ===== EXPANDABLE SNAPSHOT ROW ===== --}}
                        <tr x-show="openRow === {{ $cart->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="6" class="p-5">
                                <div class="bg-white border border-gray-200 rounded-xl p-4">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Cart Line Items ({{ $totalUnits }} units)</h4>
                                    <div class="divide-y divide-gray-100">
                                        @foreach($cart->items as $item)
                                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                                <div>
                                                    <div class="font-bold text-gray-900">{{ $item->sku?->product?->name ?? 'Product' }}</div>
                                                    <div class="text-gray-400 mt-0.5">
                                                        @if($item->sku?->sku_code) SKU: {{ $item->sku->sku_code }} · @endif
                                                        Qty: {{ $item->quantity }} × ₹{{ number_format($item->price, 2) }}
                                                    </div>
                                                </div>
                                                <div class="font-bold text-gray-900">₹{{ number_format($item->price * $item->quantity, 2) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    <p class="font-semibold text-gray-500">No abandoned carts found</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.abandoned-carts.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($carts->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $carts->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
