@extends('layouts.admin')

@section('title', 'Orders')
@section('header', 'Orders')

@section('content')
<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Order Management</h1>
            <p class="text-sm text-gray-500 mt-0.5">Track orders, payment breakdowns, fulfillment status, and customer details across all channels.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export CSV
            </a>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Orders</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_orders'] ?? 0) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">+{{ number_format($kpis['today_orders'] ?? 0) }} placed today</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Gross Revenue</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['gross_revenue'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">₹{{ number_format($kpis['today_revenue'] ?? 0) }} today (excl. cancelled)</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6m-5 0a3 3 0 110 6H9l3 3m-3-6h6m6 1a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Action Required</p>
                <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($kpis['action_required'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">{{ $stats['pending'] ?? 0 }} pending · {{ $stats['processing'] ?? 0 }} processing</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Paid & Collection</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['paid_orders'] ?? 0) }} <span class="text-sm font-semibold text-gray-400">paid</span></p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">₹{{ number_format($kpis['pending_cod_due'] ?? 0) }} balance / COD due</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== STATUS TABS ===== --}}
    @php
        $statConfig = [
            'all'        => ['label' => 'All Orders', 'dot' => 'bg-gray-900'],
            'pending'    => ['label' => 'Pending',    'dot' => 'bg-amber-500'],
            'processing' => ['label' => 'Processing', 'dot' => 'bg-blue-500'],
            'shipped'    => ['label' => 'Shipped',    'dot' => 'bg-indigo-500'],
            'delivered'  => ['label' => 'Delivered',  'dot' => 'bg-emerald-500'],
            'cancelled'  => ['label' => 'Cancelled',  'dot' => 'bg-rose-500'],
            'refunded'   => ['label' => 'Refunded',   'dot' => 'bg-gray-400'],
        ];
        $activeStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($statConfig as $key => $cfg)
            @php $isActive = $activeStatus === $key; @endphp
            <a href="{{ route('admin.orders.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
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
    <form method="GET" action="{{ route('admin.orders.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm space-y-3">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            {{-- Search --}}
            <div class="md:col-span-4 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Order #, customer, phone, city, AWB, coupon..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            {{-- Channel --}}
            <div class="md:col-span-2">
                <select name="source" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Channels</option>
                    <option value="online" {{ request('source') === 'online' ? 'selected' : '' }}>Online Store</option>
                    <option value="pos" {{ request('source') === 'pos' ? 'selected' : '' }}>POS / In-Store</option>
                </select>
            </div>

            {{-- Payment Method --}}
            <div class="md:col-span-2">
                <select name="payment_method" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Methods</option>
                    <option value="COD" {{ request('payment_method') === 'COD' ? 'selected' : '' }}>COD</option>
                    <option value="Prepaid" {{ request('payment_method') === 'Prepaid' ? 'selected' : '' }}>Prepaid</option>
                    <option value="Razorpay" {{ request('payment_method') === 'Razorpay' ? 'selected' : '' }}>Razorpay</option>
                    <option value="split" {{ request('payment_method') === 'split' ? 'selected' : '' }}>Split (POS)</option>
                </select>
            </div>

            {{-- Payment Status --}}
            <div class="md:col-span-2">
                <select name="payment_status" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Pay Status</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ request('payment_status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="refunded" {{ request('payment_status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
            </div>

            {{-- Fulfillment --}}
            <div class="md:col-span-2">
                <select name="fulfillment" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Fulfillment</option>
                    <option value="unfulfilled" {{ request('fulfillment') === 'unfulfilled' ? 'selected' : '' }}>Needs Dispatch</option>
                    <option value="shiprocket" {{ request('fulfillment') === 'shiprocket' ? 'selected' : '' }}>Shiprocket</option>
                    <option value="qikink" {{ request('fulfillment') === 'qikink' ? 'selected' : '' }}>QikInk POD</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-2">
                <label class="text-xs font-semibold text-gray-500">From:</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                    class="px-3 py-2 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-gray-900">
                <label class="text-xs font-semibold text-gray-500 ml-1">To:</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                    class="px-3 py-2 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>

            <div class="flex items-center gap-2">
                @if(request()->except('page'))
                    <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">
                        Reset Filters
                    </a>
                @endif
                <button type="submit" class="px-5 py-2 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-gray-700 transition-colors">
                    Apply Filters
                </button>
            </div>
        </div>
    </form>

    {{-- ===== ORDERS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Order & Channel</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Customer & Location</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Items</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Payment</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Total & Breakdown</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status & Fulfillment</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($orders as $order)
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

                            $payBadge = match($order->payment_status) {
                                'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'refunded' => 'bg-gray-100 text-gray-600 border-gray-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };

                            $totalUnits = $order->items->sum('quantity');
                            $isPos = $order->pos_location_id || $order->source === 'pos';
                            $customerName = $order->shippingAddress?->name ?? $order->user?->name ?? 'Guest';
                            $customerEmail = $order->shippingAddress?->email ?? $order->user?->email;
                            $customerPhone = $order->shippingAddress?->phone ?? $order->user?->phone;
                            $city = $order->shippingAddress?->city ?? $order->placed_from_city;
                            $state = $order->shippingAddress?->state ?? $order->placed_from_state;
                            $pincode = $order->shippingAddress?->postal_code ?? $order->shippingAddress?->pincode ?? null;
                        @endphp

                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            {{-- Order & Channel --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-sm font-black text-gray-900 hover:text-indigo-600 transition-colors">
                                        {{ $order->order_number }}
                                    </a>
                                    @if($isPos)
                                        <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-bold uppercase">POS</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 text-[10px] font-bold uppercase">Online</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 mt-1">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                                <div class="text-[11px] text-gray-400">{{ $order->created_at->diffForHumans() }}</div>
                                @if($order->posLocation)
                                    <div class="text-[10px] text-purple-600 font-semibold mt-1">{{ $order->posLocation->name }}</div>
                                @endif
                                @if($order->coupon_code)
                                    <div class="mt-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md text-[10px] font-bold">
                                            {{ $order->coupon_code }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            {{-- Customer & Location --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-gray-900 text-sm">{{ $customerName }}</span>
                                    @if($order->user_id)
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[9px] font-bold uppercase">Member</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-gray-50 text-gray-400 text-[9px] font-semibold uppercase">Guest</span>
                                    @endif
                                </div>
                                @if($customerPhone)
                                    <div class="text-xs text-gray-600 font-medium mt-0.5">{{ $customerPhone }}</div>
                                @endif
                                @if($customerEmail)
                                    <div class="text-xs text-gray-400 truncate max-w-[190px]" title="{{ $customerEmail }}">{{ $customerEmail }}</div>
                                @endif
                                @if($city || $state)
                                    <div class="text-[11px] text-gray-500 mt-1 flex items-center gap-1">
                                        <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>{{ collect([$city, $state, $pincode])->filter()->implode(', ') }}</span>
                                    </div>
                                @endif
                            </td>

                            {{-- Items --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex -space-x-2 shrink-0">
                                        @foreach($order->items->take(3) as $item)
                                            @php
                                                $img = null;
                                                if ($item->product) {
                                                    if ($item->sku && $item->sku->color_id) {
                                                        $colorImg = $item->product->images->where('color_id', $item->sku->color_id)->where('is_primary', true)->first()
                                                                 ?? $item->product->images->where('color_id', $item->sku->color_id)->first();
                                                        $img = $colorImg ? $colorImg->url : null;
                                                    }
                                                    if (!$img) {
                                                        $primary = $item->product->images->where('is_primary', true)->first() ?? $item->product->images->first();
                                                        $img = $primary ? $primary->url : ($item->product->image_url ?? null);
                                                    }
                                                } else {
                                                    $img = $item->image_url;
                                                }
                                                $pName = $item->product_name ?: ($item->product ? $item->product->name : 'Product');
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
                                        @php $firstItem = $order->items->first(); @endphp
                                        <div class="text-xs font-semibold text-gray-800 truncate max-w-[160px]">
                                            {{ $firstItem ? ($firstItem->product_name ?: ($firstItem->product?->name ?? 'Item')) : 'No items' }}
                                        </div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">
                                            {{ $order->items_count }} {{ Str::plural('line', $order->items_count) }} · {{ $totalUnits }} {{ Str::plural('unit', $totalUnits) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Payment --}}
                            <td class="py-4 px-4">
                                <div class="text-xs font-bold text-gray-900 uppercase">{{ $order->payment_method ?? '—' }}</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wide {{ $payBadge }}">
                                        {{ $order->payment_method === 'COD' && $order->payment_status === 'pending' ? 'COD Due' : $order->payment_status }}
                                    </span>
                                </div>
                                @if($order->payment_method === 'split' || $order->amount_cash > 0 || $order->amount_upi > 0)
                                    <div class="text-[10px] text-gray-500 mt-1 space-x-1.5">
                                        @if($order->amount_cash > 0) <span>Cash ₹{{ (int)$order->amount_cash }}</span> @endif
                                        @if($order->amount_upi > 0) <span class="text-purple-600 font-semibold">UPI ₹{{ (int)$order->amount_upi }}</span> @endif
                                    </div>
                                @endif
                                @if($order->amount_paid > 0 && $order->balance_due > 0)
                                    <div class="text-[10px] text-gray-500 mt-1">
                                        Paid ₹{{ number_format($order->amount_paid) }} · Due ₹{{ number_format($order->balance_due) }}
                                    </div>
                                @endif
                                @if($order->transaction_id)
                                    <div class="text-[10px] text-gray-400 mt-1 font-mono truncate max-w-[115px]" title="{{ $order->transaction_id }}">{{ $order->transaction_id }}</div>
                                @endif
                            </td>

                            {{-- Total & Breakdown --}}
                            <td class="py-4 px-4">
                                <div class="text-sm font-black text-gray-900">₹{{ number_format($order->total_amount, 2) }}</div>
                                <div class="text-[11px] text-gray-500 mt-0.5 space-y-0.5">
                                    @if($order->discount_amount > 0)
                                        <div class="text-emerald-600 font-medium">-₹{{ number_format($order->discount_amount) }} discount</div>
                                    @endif
                                    @if($order->shipping_amount > 0)
                                        <div>+₹{{ number_format($order->shipping_amount) }} shipping</div>
                                    @endif
                                    @if($order->tax_amount > 0)
                                        <div>₹{{ number_format($order->tax_amount) }} tax</div>
                                    @endif
                                    @if($order->amount_refunded > 0)
                                        <div class="text-rose-600 font-semibold">Refunded ₹{{ number_format($order->amount_refunded) }}</div>
                                    @endif
                                </div>
                                @if($order->referrer_id || $order->referral_code_used)
                                    <div class="mt-1.5">
                                        <a href="{{ $order->referrer_id ? route('admin.online-store.referrals.show', $order->referrer_id) : route('admin.online-store.referrals.index') }}"
                                           title="Referred via {{ $order->referral_code_used }}"
                                           class="inline-flex items-center px-2 py-0.5 rounded-md bg-purple-100 text-purple-700 text-[10px] font-bold uppercase tracking-wider hover:bg-purple-200 transition-colors">
                                            Referral{{ $order->referral_code_used ? ' · '.$order->referral_code_used : '' }}
                                        </a>
                                    </div>
                                @endif
                            </td>

                            {{-- Status & Fulfillment --}}
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $statusClass }}">
                                    {{ $order->status_label }}
                                </span>

                                <div class="mt-1.5 space-y-1">
                                    @if($order->tracking_number || $order->tracking_url)
                                        <div class="flex items-center gap-1.5 text-xs">
                                            @if($order->tracking_url)
                                                <a href="{{ $order->tracking_url }}" target="_blank" class="font-semibold text-indigo-600 hover:underline">
                                                    {{ $order->tracking_number ?: 'Track Shipment' }}
                                                </a>
                                            @else
                                                <span class="font-mono text-gray-700 font-semibold">{{ $order->tracking_number }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    @if($order->courier_partner)
                                        <div class="text-[11px] text-gray-500">{{ $order->courier_partner }}</div>
                                    @endif

                                    @if($order->shiprocket_order_id)
                                        <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">
                                            Shiprocket #{{ $order->shiprocket_order_id }}
                                        </div>
                                    @endif

                                    @if($order->qikink_order_id)
                                        <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[10px] font-semibold">
                                            QikInk #{{ $order->qikink_order_id }}
                                        </div>
                                    @elseif($order->qikink_sync_error && $order->source !== 'pos' && !$order->pos_location_id && !str_starts_with((string) $order->order_number, 'POS-'))
                                        <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-semibold" title="{{ $order->qikink_sync_error }}">
                                            QikInk Sync Error
                                        </div>
                                    @endif

                                    @if(str_contains((string) $order->notes, 'Exchange against Order #'))
                                        @php
                                            preg_match('/Order #([A-Z0-9-]+)/', $order->notes, $matches);
                                            $parentOrderNumber = $matches[1] ?? null;
                                        @endphp
                                        @if($parentOrderNumber)
                                            <div class="text-[10px] text-blue-600 font-semibold">
                                                Exchange of <a href="{{ route('admin.orders.index', ['search' => $parentOrderNumber]) }}" class="underline">{{ $parentOrderNumber }}</a>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            {{-- Actions --}}
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="openRow = (openRow === {{ $order->id }} ? null : {{ $order->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors"
                                        title="Quick preview">
                                        <span x-text="openRow === {{ $order->id }} ? 'Hide' : 'Preview'"></span>
                                    </button>
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Manage
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        {{-- ===== EXPANDABLE SNAPSHOT ROW ===== --}}
                        <tr x-show="openRow === {{ $order->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="7" class="p-5">
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                                    {{-- Line Items --}}
                                    <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl p-4">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Order Items ({{ $totalUnits }} units)</h4>
                                        <div class="divide-y divide-gray-100">
                                            @foreach($order->items as $item)
                                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-gray-900">{{ $item->product_name ?: ($item->product?->name ?? 'Product') }}</div>
                                                        <div class="text-gray-400 mt-0.5">
                                                            @if($item->sku?->sku_code) SKU: {{ $item->sku->sku_code }} · @endif
                                                            Qty: {{ $item->quantity }} × ₹{{ number_format($item->price, 2) }}
                                                            @if(($item->returned_quantity ?? 0) > 0)
                                                                <span class="text-rose-600 font-semibold ml-1">({{ $item->returned_quantity }} returned)</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="font-bold text-gray-900 shrink-0">₹{{ number_format($item->price * $item->quantity, 2) }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Shipping & Notes --}}
                                    <div class="bg-white border border-gray-200 rounded-xl p-4 space-y-3 text-xs">
                                        <div>
                                            <h4 class="font-bold uppercase tracking-wider text-gray-500 mb-1">Shipping Address</h4>
                                            @if($order->shippingAddress)
                                                <p class="font-semibold text-gray-900">{{ $order->shippingAddress->name }}</p>
                                                <p class="text-gray-600 mt-0.5">
                                                    {{ collect([$order->shippingAddress->address_line1, $order->shippingAddress->address_line2, $order->shippingAddress->city, $order->shippingAddress->state, $pincode])->filter()->implode(', ') }}
                                                </p>
                                                @if($order->shippingAddress->phone)
                                                    <p class="text-gray-500 mt-0.5">Phone: {{ $order->shippingAddress->phone }}</p>
                                                @endif
                                            @else
                                                <p class="text-gray-400">No shipping address recorded (POS / Pickup)</p>
                                            @endif
                                        </div>

                                        @if($order->notes)
                                            <div class="pt-2 border-t border-gray-100">
                                                <h4 class="font-bold uppercase tracking-wider text-gray-500 mb-1">Order Notes</h4>
                                                <p class="text-gray-600 whitespace-pre-line">{{ $order->notes }}</p>
                                            </div>
                                        @endif

                                        @if($order->shipped_at || $order->delivered_at)
                                            <div class="pt-2 border-t border-gray-100 text-gray-500 space-y-0.5">
                                                @if($order->shipped_at)
                                                    <div>Shipped: <span class="font-semibold text-gray-700">{{ $order->shipped_at->format('d M Y, h:i A') }}</span></div>
                                                @endif
                                                @if($order->delivered_at)
                                                    <div>Delivered: <span class="font-semibold text-emerald-700">{{ $order->delivered_at->format('d M Y, h:i A') }}</span></div>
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                    <p class="font-semibold text-gray-500">No orders found matching your filters</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.orders.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($orders->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
