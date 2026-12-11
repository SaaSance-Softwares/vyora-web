@extends('layouts.admin')

@section('title', 'Customers')
@section('header', 'Customers')

@section('content')
<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Customer Management</h1>
            <p class="text-sm text-gray-500 mt-0.5">Track registered shoppers, repeat buyers, lifetime spend, and saved delivery addresses.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.customers.export', ['format' => 'csv']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export CSV
            </a>
            <a href="{{ route('admin.customers.export', ['format' => 'excel']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Excel
            </a>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Customers</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_customers'] ?? 0) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">+{{ number_format($kpis['new_this_month'] ?? 0) }} joined this month</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Repeat Buyers</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['repeat_buyers'] ?? 0) }}</p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">2+ completed orders</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Lifetime Revenue</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($kpis['total_ltv'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Across all active orders</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Reachable by Phone</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['with_phone'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Customers with phone on file</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== SEGMENT TABS ===== --}}
    @php
        $segments = [
            'all'    => ['label' => 'All Customers',    'dot' => 'bg-gray-900'],
            'repeat' => ['label' => 'Repeat Buyers',    'dot' => 'bg-indigo-500'],
            'single' => ['label' => 'First-Time Buyers', 'dot' => 'bg-emerald-500'],
            'none'   => ['label' => 'No Orders Yet',    'dot' => 'bg-amber-500'],
        ];
        $activeSegment = request('segment', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($segments as $key => $cfg)
            @php $isActive = $activeSegment === $key; @endphp
            <a href="{{ route('admin.customers.index', array_merge(request()->except('segment', 'page'), ['segment' => $key])) }}"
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
    <form method="GET" action="{{ route('admin.customers.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <input type="hidden" name="segment" value="{{ $activeSegment }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-7 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by customer name, email, or phone..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            <div class="md:col-span-3">
                <select name="provider" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Sign-in Methods</option>
                    <option value="email" {{ request('provider') === 'email' ? 'selected' : '' }}>Email / Password</option>
                    <option value="google" {{ request('provider') === 'google' ? 'selected' : '' }}>Google</option>
                    <option value="facebook" {{ request('provider') === 'facebook' ? 'selected' : '' }}>Facebook</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center justify-end gap-2">
                @if(request('search') || request('provider'))
                    <a href="{{ route('admin.customers.index', ['segment' => $activeSegment]) }}"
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

    {{-- ===== CUSTOMERS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Location</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Sign-in</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Orders</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Lifetime Spend</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Joined</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($customers as $customer)
                        @php
                            $primaryAddr = $customer->addresses->first();
                            $spent = (float) ($customer->orders_sum_total_amount ?? 0);
                            $aov = $customer->orders_count > 0 ? $spent / $customer->orders_count : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gray-900 text-white flex items-center justify-center text-xs font-black shrink-0 uppercase">
                                        {{ Str::substr($customer->name ?? 'C', 0, 2) }}
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.customers.show', $customer->id) }}" class="font-bold text-gray-900 text-sm hover:text-indigo-600 transition-colors">
                                            {{ $customer->name }}
                                        </a>
                                        <div class="text-xs text-gray-500 truncate max-w-[220px]">{{ $customer->email }}</div>
                                        @if($customer->phone)
                                            <div class="text-xs text-gray-600 font-medium mt-0.5">{{ $customer->phone }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                @if($primaryAddr)
                                    <div class="text-xs font-semibold text-gray-800">{{ $primaryAddr->city }}{{ $primaryAddr->state ? ', '.$primaryAddr->state : '' }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $customer->addresses->count() }} saved {{ Str::plural('address', $customer->addresses->count()) }}</div>
                                @else
                                    <span class="text-xs text-gray-400">No address saved</span>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                @if($customer->provider)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-indigo-100 text-indigo-800">
                                        {{ $customer->provider }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-700">
                                        Email
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-sm font-black text-gray-900">{{ $customer->orders_count }}</div>
                                <div class="text-[11px] text-gray-400">{{ $customer->orders_count >= 2 ? 'Repeat buyer' : ($customer->orders_count === 1 ? 'First-time' : 'Prospect') }}</div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-sm font-black text-gray-900">₹{{ number_format($spent, 2) }}</div>
                                @if($customer->orders_count > 0)
                                    <div class="text-[11px] text-gray-500 mt-0.5">Avg ₹{{ number_format($aov) }} / order</div>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-xs font-semibold text-gray-700">{{ $customer->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-gray-400 mt-0.5">{{ $customer->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="openRow = (openRow === {{ $customer->id }} ? null : {{ $customer->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        <span x-text="openRow === {{ $customer->id }} ? 'Hide' : 'Preview'"></span>
                                    </button>
                                    <a href="{{ route('admin.customers.show', $customer->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Manage
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        {{-- ===== EXPANDABLE SNAPSHOT ROW ===== --}}
                        <tr x-show="openRow === {{ $customer->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="7" class="p-5">
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                    <div class="bg-white border border-gray-200 rounded-xl p-4">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Saved Addresses ({{ $customer->addresses->count() }})</h4>
                                        @forelse($customer->addresses as $addr)
                                            <div class="py-2 border-b last:border-b-0 border-gray-100 text-xs">
                                                <div class="font-bold text-gray-900">{{ $addr->name }} @if($addr->phone)<span class="text-gray-500 font-normal">· {{ $addr->phone }}</span>@endif</div>
                                                <div class="text-gray-600 mt-0.5">{{ collect([$addr->address_line1, $addr->address_line2, $addr->city, $addr->state, $addr->postal_code ?? $addr->pincode])->filter()->implode(', ') }}</div>
                                            </div>
                                        @empty
                                            <p class="text-xs text-gray-400">No addresses saved by this customer yet.</p>
                                        @endforelse
                                    </div>
                                    <div class="bg-white border border-gray-200 rounded-xl p-4 text-xs space-y-2">
                                        <h4 class="font-bold uppercase tracking-wider text-gray-500">Account Snapshot</h4>
                                        <div class="flex justify-between"><span class="text-gray-500">Customer ID</span><span class="font-mono font-bold text-gray-900">#{{ $customer->id }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Email Verified</span><span class="font-semibold {{ $customer->email_verified_at ? 'text-emerald-600' : 'text-amber-600' }}">{{ $customer->email_verified_at ? 'Verified' : 'Unverified' }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Registered</span><span class="font-semibold text-gray-800">{{ $customer->created_at->format('d M Y, h:i A') }}</span></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <p class="font-semibold text-gray-500">No customers found matching your filters</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.customers.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
