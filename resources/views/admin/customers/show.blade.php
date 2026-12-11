@extends('layouts.admin')

@section('title', $customer->name . ' — Customer')
@section('header', 'Customer Details')

@section('content')
<div class="w-full space-y-6" x-data="{ activeTab: 'orders', openOrder: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.customers.index') }}"
               class="w-10 h-10 rounded-xl bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors flex items-center justify-center shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="w-12 h-12 rounded-2xl bg-gray-900 text-white flex items-center justify-center text-sm font-black uppercase shrink-0">
                {{ Str::substr($customer->name ?? 'C', 0, 2) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $customer->name }}</h1>
                    @if($customer->orders->count() >= 2)
                        <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-bold uppercase tracking-wider">Repeat Buyer</span>
                    @elseif($customer->orders->count() === 1)
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">Customer</span>
                    @else
                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wider">Prospect</span>
                    @endif
                    @if($customer->provider)
                        <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-700 text-[10px] font-bold uppercase tracking-wider">{{ $customer->provider }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-bold uppercase tracking-wider">Email Auth</span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 mt-0.5">
                    Customer #{{ $customer->id }} · Registered {{ $customer->created_at->format('d M Y, h:i A') }} ({{ $customer->created_at->diffForHumans() }})
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($customer->email)
                <a href="mailto:{{ $customer->email }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                    <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Email Customer
                </a>
            @endif
            @if($customer->phone)
                <a href="tel:{{ $customer->phone }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    Call {{ $customer->phone }}
                </a>
            @endif
        </div>
    </div>

    {{-- ===== 4 KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Lifetime Spend</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['total_spent'], 2) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">₹{{ number_format($kpis['total_refunded'], 2) }} refunded</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Orders</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_orders']) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $kpis['delivered_orders'] }} delivered · {{ $kpis['cancelled_orders'] }} cancelled</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Avg Order Value</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['aov'], 2) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">
                    {{ $kpis['last_order_at'] ? 'Last order ' . $kpis['last_order_at']->diffForHumans() : 'No orders placed yet' }}
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Returns & Reviews</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $kpis['returns_count'] }} <span class="text-sm font-semibold text-gray-400">/ {{ $kpis['reviews_count'] }}</span></p>
                <p class="text-xs text-gray-500 font-medium mt-1">{{ $kpis['returns_count'] }} RMA · {{ $kpis['reviews_count'] }} reviews</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== MAIN 12-COL LAYOUT ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- ===== LEFT SIDEBAR: PROFILE, CONSENT, ADDRESSES ===== --}}
        <div class="lg:col-span-4 space-y-6">

            {{-- Contact & Identity --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Contact & Identity</h3>
                    @if($customer->email_verified_at)
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">Verified</span>
                    @else
                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wider">Unverified</span>
                    @endif
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Email Address</div>
                        <div class="text-sm font-semibold text-gray-900 mt-0.5 break-all">{{ $customer->email }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Phone Number</div>
                        <div class="text-sm font-semibold text-gray-900 mt-0.5">{{ $customer->phone ?: 'Not provided' }}</div>
                    </div>
                    @if($customer->registration_ip || $customer->city || $customer->state || $customer->country)
                        <div class="pt-4 border-t border-gray-100 space-y-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Registration Location</div>
                            <div class="text-sm font-semibold text-gray-900">
                                {{ collect([$customer->city, $customer->state, $customer->country])->filter()->join(', ') ?: 'Unknown Location' }}
                            </div>
                            @if($customer->registration_ip)
                                <div class="text-xs font-mono text-gray-500">IP: {{ $customer->registration_ip }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- DPDP Privacy & Consent --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">DPDP Consent Records</h3>
                    <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-700 text-[10px] font-bold uppercase tracking-wider">Privacy</span>
                </div>
                @php
                    $prefs = is_array($customer->marketing_preferences)
                        ? $customer->marketing_preferences
                        : (json_decode($customer->marketing_preferences ?? '[]', true) ?: []);
                    $emailConsented = array_key_exists('email', $prefs)
                        ? (bool) $prefs['email']
                        : (bool) $customer->has_consented_to_marketing;
                    $whatsappConsented = array_key_exists('whatsapp', $prefs)
                        ? (bool) $prefs['whatsapp']
                        : (bool) ($customer->whatsapp_marketing_consent ?? false);
                    $smsConsented = array_key_exists('sms', $prefs)
                        ? (bool) $prefs['sms']
                        : false;
                    $marketingChannels = [
                        'email'    => ['label' => 'Marketing Emails', 'consented' => $emailConsented],
                        'whatsapp' => ['label' => 'WhatsApp Marketing', 'consented' => $whatsappConsented],
                        'sms'      => ['label' => 'SMS Marketing', 'consented' => $smsConsented],
                    ];
                    foreach ($prefs as $key => $val) {
                        if (!isset($marketingChannels[$key])) {
                            $marketingChannels[$key] = [
                                'label'     => ucfirst(str_replace('_', ' ', $key)) . ' Marketing',
                                'consented' => (bool) $val,
                            ];
                        }
                    }
                @endphp
                <div class="p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-700">Terms of Service</span>
                        @if($customer->has_consented_to_terms)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">Consented</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-100 text-rose-800">No Record</span>
                        @endif
                    </div>
                    @foreach($marketingChannels as $channel)
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-700">{{ $channel['label'] }}</span>
                            @if($channel['consented'])
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">Consented</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-gray-100 text-gray-600">Opted Out</span>
                            @endif
                        </div>
                    @endforeach
                    @if($customer->consent_timestamp)
                        <div class="pt-3 border-t border-gray-100 text-xs text-gray-500 space-y-0.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1">Consent Audit Trail</div>
                            <div>Timestamp: <span class="font-semibold text-gray-900">{{ \Carbon\Carbon::parse($customer->consent_timestamp)->format('d M Y, h:i A') }}</span></div>
                            <div>IP Address: <span class="font-mono font-semibold text-gray-900">{{ $customer->consent_ip_address ?? 'Unknown' }}</span></div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Saved Addresses --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Saved Addresses</h3>
                    <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-bold">{{ $customer->addresses->count() }}</span>
                </div>
                <div class="p-5 space-y-3">
                    @forelse($customer->addresses as $address)
                        <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-100">
                            <div class="flex justify-between items-center mb-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">{{ $address->type ?? 'Address' }}</span>
                                @if($address->is_default)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Default</span>
                                @endif
                            </div>
                            <div class="text-xs font-bold text-gray-900">{{ $address->name }}</div>
                            @if($address->phone)
                                <div class="text-xs text-gray-500 mt-0.5">{{ $address->phone }}</div>
                            @endif
                            <div class="text-xs text-gray-600 mt-1 leading-relaxed">
                                {{ $address->address_line1 }}@if($address->address_line2), {{ $address->address_line2 }}@endif<br>
                                {{ $address->city }}, {{ $address->state }} {{ $address->zip_code ?? $address->postal_code ?? $address->pincode }}<br>
                                {{ $address->country }}
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 text-center py-4">No addresses saved yet.</p>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- ===== RIGHT WORKSPACE: ORDERS, RETURNS, REVIEWS ===== --}}
        <div class="lg:col-span-8 space-y-4">

            {{-- Tab Switcher --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" @click="activeTab = 'orders'"
                    :class="activeTab === 'orders' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border">
                    <span>Order History</span>
                    <span :class="activeTab === 'orders' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'" class="px-1.5 py-0.5 rounded-md text-[10px]">{{ $customer->orders->count() }}</span>
                </button>

                <button type="button" @click="activeTab = 'returns'"
                    :class="activeTab === 'returns' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border">
                    <span>Returns & Exchanges</span>
                    <span :class="activeTab === 'returns' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'" class="px-1.5 py-0.5 rounded-md text-[10px]">{{ $returns->count() }}</span>
                </button>

                <button type="button" @click="activeTab = 'reviews'"
                    :class="activeTab === 'reviews' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border">
                    <span>Product Reviews</span>
                    <span :class="activeTab === 'reviews' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'" class="px-1.5 py-0.5 rounded-md text-[10px]">{{ $reviews->count() }}</span>
                </button>
            </div>

            {{-- TAB 1: ORDER HISTORY --}}
            <div x-show="activeTab === 'orders'" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Order & Channel</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Items</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Payment</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($customer->orders as $order)
                                @php
                                    $statusConfig = [
                                        'pending'    => 'bg-amber-100 text-amber-800',
                                        'processing' => 'bg-blue-100 text-blue-800',
                                        'shipped'    => 'bg-indigo-100 text-indigo-800',
                                        'delivered'  => 'bg-emerald-100 text-emerald-800',
                                        'cancelled'  => 'bg-rose-100 text-rose-800',
                                        'refunded'   => 'bg-gray-100 text-gray-700',
                                    ];
                                    $statusClass = $statusConfig[$order->status] ?? 'bg-gray-100 text-gray-700';
                                    $isPos = $order->pos_location_id || $order->source === 'pos';
                                    $totalUnits = $order->items->sum('quantity');
                                @endphp
                                <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-sm font-black text-gray-900 hover:text-indigo-600">{{ $order->order_number }}</a>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $isPos ? 'bg-purple-100 text-purple-700' : 'bg-sky-50 text-sky-700' }}">
                                                {{ $isPos ? 'POS' : 'Online' }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="text-xs font-semibold text-gray-800">{{ $order->items->count() }} {{ Str::plural('line', $order->items->count()) }} · {{ $totalUnits }} {{ Str::plural('unit', $totalUnits) }}</div>
                                        @if($order->items->first())
                                            <div class="text-[11px] text-gray-400 truncate max-w-[160px] mt-0.5">{{ $order->items->first()->product_name ?: ($order->items->first()->product?->name ?? 'Item') }}</div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="text-xs font-bold text-gray-800 uppercase">{{ $order->payment_method ?? '—' }}</div>
                                        <div class="text-[11px] font-semibold uppercase {{ $order->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $order->payment_status }}</div>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $statusClass }}">
                                            {{ $order->status_label }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="text-sm font-black text-gray-900">₹{{ number_format($order->total_amount, 2) }}</div>
                                        @if($order->discount_amount > 0)
                                            <div class="text-[11px] text-emerald-600 font-medium">-₹{{ number_format($order->discount_amount) }} off</div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                @click="openOrder = (openOrder === {{ $order->id }} ? null : {{ $order->id }})"
                                                class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                                <span x-text="openOrder === {{ $order->id }} ? 'Hide' : 'Preview'"></span>
                                            </button>
                                            <a href="{{ route('admin.orders.show', $order) }}"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                                Manage
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <tr x-show="openOrder === {{ $order->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                                    <td colspan="6" class="p-4">
                                        <div class="bg-white border border-gray-200 rounded-xl p-4 divide-y divide-gray-100">
                                            @foreach($order->items as $item)
                                                <div class="py-2 flex items-center justify-between text-xs">
                                                    <div>
                                                        <span class="font-bold text-gray-900">{{ $item->product_name ?: ($item->product?->name ?? 'Product') }}</span>
                                                        <span class="text-gray-400 ml-2">Qty: {{ $item->quantity }} × ₹{{ number_format($item->price, 2) }}</span>
                                                    </div>
                                                    <span class="font-bold text-gray-900">₹{{ number_format($item->price * $item->quantity, 2) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-16 text-center text-sm text-gray-500">
                                        This customer hasn't placed any orders yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 2: RETURNS & EXCHANGES --}}
            <div x-show="activeTab === 'returns'" x-cloak class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">RMA & Order</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Refund / Fee</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Requested</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($returns as $ret)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-4 px-4">
                                        <div class="font-mono text-xs font-bold text-gray-900">{{ $ret->order?->order_number ?? 'N/A' }}</div>
                                        <div class="text-[11px] font-mono text-gray-400">RMA #{{ strtoupper(Str::limit($ret->uuid, 8, '')) }}</div>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $ret->type === 'return' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">{{ $ret->type }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase bg-gray-100 text-gray-700">{{ $ret->status }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-xs">
                                        <div class="font-bold text-emerald-700">₹{{ number_format($ret->refund_amount, 2) }}</div>
                                        @if($ret->fee_deducted > 0)
                                            <div class="text-rose-600">Fee: ₹{{ number_format($ret->fee_deducted, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-xs text-gray-500">{{ $ret->created_at->format('d M Y') }}</td>
                                    <td class="py-4 px-4 text-right">
                                        <a href="{{ route('admin.returns.show', $ret->id) }}" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">Review</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-16 text-center text-sm text-gray-500">No return or exchange requests from this customer.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 3: PRODUCT REVIEWS --}}
            <div x-show="activeTab === 'reviews'" x-cloak class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="divide-y divide-gray-100">
                    @forelse($reviews as $rev)
                        <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-gray-900">{{ $rev->product?->name ?? 'Product' }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $rev->is_approved ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $rev->is_approved ? 'Approved' : 'Pending' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-0.5 text-amber-400">
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="w-3.5 h-3.5 fill-current {{ $i <= $rev->rating ? 'text-amber-400' : 'text-gray-200' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endfor
                                </div>
                                <p class="text-xs text-gray-700 pt-1">{{ $rev->comment ?: 'No written comment.' }}</p>
                                @if($rev->admin_reply)
                                    <div class="mt-2 bg-gray-50 border-l-2 border-gray-900 px-2.5 py-1.5 rounded-r-lg text-[11px] text-gray-700">
                                        <span class="font-bold text-gray-900">Reply:</span> {{ $rev->admin_reply }}
                                    </div>
                                @endif
                            </div>
                            <div class="text-xs text-gray-400 shrink-0">{{ $rev->created_at->format('d M Y') }}</div>
                        </div>
                    @empty
                        <div class="py-16 text-center text-sm text-gray-500">This customer hasn't submitted any product reviews yet.</div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
