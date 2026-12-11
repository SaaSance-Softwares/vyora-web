@extends('layouts.admin')
@section('header', 'Refer & Earn')

@section('content')
<div class="w-full space-y-6" x-data="{ moreModal: null, confirmSuspend: false }">
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Refer &amp; Earn</h1>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $settings['enabled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                    {{ $settings['enabled'] ? 'Active' : 'Paused' }}
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                URL-based customer referrals · Threshold: <strong class="text-gray-700">{{ $currencySymbol }}{{ number_format($settings['payout_threshold'], 0) }}</strong> · Return Hold: <strong class="text-gray-700">{{ $settings['return_window_days'] }} days</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <form action="{{ route('admin.online-store.referrals.unlock-now') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Process Unlocks</span>
                </button>
            </form>
            <a href="{{ route('admin.online-store.referrals.settings') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span>Program Settings</span>
            </a>
        </div>
    </div>

    {{-- KPI Summary Cards (4-Column Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Active Referrers</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['active_referrers']) }}</p>
                <p class="text-xs text-gray-500 font-semibold mt-1">{{ $stats['total_referrers'] }} total · {{ $stats['pending_approvals'] }} pending</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Link Visits</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['total_clicks']) }}</p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">{{ number_format($stats['total_purchases']) }} referred purchases</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"></path></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">In Return Hold</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($stats['pending_commission'], 2) }}</p>
                <p class="text-xs text-amber-600 font-semibold mt-1">Awaiting {{ $settings['return_window_days'] }}d window</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Available / Redeemed</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($stats['available_commission'], 2) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $currencySymbol }}{{ number_format($stats['redeemed_commission'], 2) }} converted</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
    </div>

    {{-- Invite / Activate Customer Card --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-gray-900">Invite or Activate Customer</h2>
            <p class="text-xs text-gray-500 mt-0.5">Select any customer to generate their personal referral link and optionally set a custom commission rate.</p>
        </div>

        <form action="{{ route('admin.online-store.referrals.invite') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-4">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Customer</label>
                <select name="user_id" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                    <option value="">Select a customer...</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">
                            {{ $customer->name }} ({{ $customer->phone ?: $customer->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Onboarding Action</label>
                <select name="status" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                    <option value="active">Activate Immediately</option>
                    <option value="invited">Send Invite (User Accepts)</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Commission Type</label>
                <select name="commission_type" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                    <option value="">Global ({{ ucfirst($settings['commission_type']) }})</option>
                    <option value="percentage">Percentage (%)</option>
                    <option value="flat">Flat ({{ $currencySymbol }})</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Custom Rate</label>
                <input type="number" step="0.01" min="0" name="commission_value" placeholder="Global: {{ $settings['commission_value'] }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
            </div>

            <div class="md:col-span-1">
                <button type="submit" class="w-full px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm whitespace-nowrap">
                    + Add
                </button>
            </div>
        </form>
    </div>

    {{-- Pending Cashout Requests Queue --}}
    @if($pendingCashouts->isNotEmpty())
        <div class="bg-white border border-amber-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-amber-100 bg-amber-50/50 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Pending Cashout Requests ({{ $pendingCashouts->count() }})</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Transfer via UPI or Bank, enter the UTR reference, and mark as paid.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Referrer</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Amount &amp; Method</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">UPI &amp; Bank Details</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Process Payout</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($pendingCashouts as $cashout)
                            @php $pd = $cashout->payout_details ?? []; @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                <td class="py-4 px-4">
                                    <div class="text-sm font-bold text-gray-900">{{ $cashout->referrer?->user?->name ?? 'Referrer' }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $cashout->created_at?->format('d M Y, h:i A') }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="text-sm font-black text-gray-900">{{ $currencySymbol }}{{ number_format($cashout->amount, 2) }}</div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-800 mt-1">
                                        Preferred: {{ strtoupper($cashout->payout_method ?: 'upi') }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-xs text-gray-700 space-y-1">
                                    <div><span class="font-bold text-gray-500">UPI:</span> <code class="font-mono bg-gray-100 px-1.5 py-0.5 rounded">{{ $pd['upi_id'] ?? '-' }}</code></div>
                                    <div>
                                        <span class="font-bold text-gray-500">Bank:</span>
                                        {{ $pd['bank_account_name'] ?? '-' }} ·
                                        <code class="font-mono">{{ $pd['bank_account_number'] ?? '-' }}</code> ·
                                        IFSC: <code class="font-mono">{{ $pd['bank_ifsc'] ?? '-' }}</code>
                                        @if(!empty($pd['bank_name'])) ({{ $pd['bank_name'] }}) @endif
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <form action="{{ route('admin.online-store.referrals.redemptions.process', $cashout) }}" method="POST" class="inline-flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="action" value="paid">
                                            <input type="text" name="utr_reference" required placeholder="Enter UTR / Ref #" class="w-40 px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-mono text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                                            <button type="submit" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-black transition-colors">
                                                Mark Paid
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.online-store.referrals.redemptions.process', $cashout) }}" method="POST" onsubmit="return confirm('Reject this cashout and refund ₹{{ $cashout->amount }} to referrer?')">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Status Tabs --}}
    @php
        $tabs = [
            '' => ['label' => 'All', 'dot' => 'bg-gray-400', 'count' => $statusCounts['all']],
            'active' => ['label' => 'Active', 'dot' => 'bg-emerald-500', 'count' => $statusCounts['active']],
            'invited' => ['label' => 'Invited', 'dot' => 'bg-blue-500', 'count' => $statusCounts['invited']],
            'pending' => ['label' => 'Pending Approval', 'dot' => 'bg-amber-500', 'count' => $statusCounts['pending']],
            'suspended' => ['label' => 'Suspended', 'dot' => 'bg-rose-500', 'count' => $statusCounts['suspended']],
        ];
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($tabs as $key => $tab)
            @php $isActive = ($status ?? '') === $key; @endphp
            <a href="{{ route('admin.online-store.referrals.index', array_filter(['status' => $key, 'search' => $search])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border {{ $isActive ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $tab['dot'] }}"></span>
                <span>{{ $tab['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Search Bar --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.online-store.referrals.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            @if($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by customer name, phone, email, or referral code..." class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">
                    Search
                </button>
                @if($search || $status)
                    <a href="{{ route('admin.online-store.referrals.index') }}" class="px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Referrers Table --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Referrer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Tracking URL</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Visits (Unique)</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Orders</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Pending Hold</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Available</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Redeemed</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($referrers as $referrer)
                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            <td class="py-4 px-4">
                                <div class="text-sm font-bold text-gray-900">{{ $referrer->user?->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $referrer->user?->phone ?: $referrer->user?->email }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2">
                                    <code class="text-xs font-mono bg-gray-100 px-2.5 py-1 rounded-lg text-gray-800">{{ $referrer->tracking_url }}</code>
                                    <button type="button" onclick="navigator.clipboard.writeText('{{ $referrer->tracking_url }}')" class="px-2 py-1 border border-gray-200 bg-white text-gray-600 rounded-lg text-[11px] font-semibold hover:bg-gray-50 transition-colors">
                                        Copy
                                    </button>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-right">
                                <span class="text-sm font-bold text-gray-900">{{ number_format($referrer->total_clicks) }}</span>
                                <span class="text-xs text-gray-400">({{ number_format($referrer->unique_clicks) }})</span>
                            </td>
                            <td class="py-4 px-4 text-right text-sm font-bold text-gray-900">{{ number_format($referrer->orders_count) }}</td>
                            <td class="py-4 px-4 text-right text-sm font-bold text-amber-600">{{ $currencySymbol }}{{ number_format($referrer->pending_balance, 2) }}</td>
                            <td class="py-4 px-4 text-right text-sm font-bold text-emerald-600">{{ $currencySymbol }}{{ number_format($referrer->available_balance, 2) }}</td>
                            <td class="py-4 px-4 text-right text-xs font-semibold text-gray-700">{{ $currencySymbol }}{{ number_format($referrer->redeemed_balance, 2) }}</td>
                            <td class="py-4 px-4 text-center">
                                @php
                                    $badge = match($referrer->status) {
                                        'active' => 'bg-emerald-100 text-emerald-800',
                                        'invited' => 'bg-blue-100 text-blue-800',
                                        'pending' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-rose-100 text-rose-800',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $badge }}">{{ $referrer->status }}</span>
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.online-store.referrals.show', $referrer) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Manage
                                    </a>
                                    @if($referrer->status !== 'active')
                                        <form action="{{ route('admin.online-store.referrals.status', $referrer) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="px-2.5 py-1.5 border border-gray-200 bg-white text-emerald-700 rounded-lg text-xs font-semibold hover:bg-emerald-50 transition-colors">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                    <button
                                        type="button"
                                        @click="moreModal = {
                                            id: {{ $referrer->id }},
                                            name: {{ Js::from($referrer->user?->name ?? 'Unknown') }},
                                            code: {{ Js::from($referrer->referral_code) }},
                                            status: {{ Js::from($referrer->status) }},
                                            actionUrl: {{ Js::from(route('admin.online-store.referrals.status', $referrer)) }},
                                            manageUrl: {{ Js::from(route('admin.online-store.referrals.show', $referrer)) }}
                                        }; confirmSuspend = false"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors"
                                    >
                                        More
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-20 text-center">
                                <svg class="w-12 h-12 opacity-30 mx-auto text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                <p class="font-semibold text-gray-500 text-sm">No referrers found</p>
                                @if($search || $status)
                                    <a href="{{ route('admin.online-store.referrals.index') }}" class="inline-block mt-2 text-xs font-bold text-gray-900 underline">Clear all filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($referrers->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $referrers->links() }}
            </div>
        @endif
    </div>

    {{-- More Actions Modal --}}
    <div
        x-show="moreModal !== null"
        x-cloak
        @keydown.escape.window="moreModal = null; confirmSuspend = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
    >
        <div
            @click.away="moreModal = null; confirmSuspend = false"
            class="w-full max-w-md bg-white border border-gray-100 rounded-2xl shadow-xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900" x-text="moreModal?.name"></h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Code: <code class="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-gray-800" x-text="moreModal?.code"></code>
                        · Status: <span class="font-bold uppercase" x-text="moreModal?.status"></span>
                    </p>
                </div>
                <button type="button" @click="moreModal = null; confirmSuspend = false" class="text-gray-400 hover:text-gray-700 text-lg leading-none">&times;</button>
            </div>

            <div class="p-6 space-y-4">
                <a :href="moreModal?.manageUrl" class="flex items-center justify-between w-full px-4 py-3 border border-gray-200 rounded-xl text-xs font-bold text-gray-800 hover:bg-gray-50 transition-colors">
                    <span>View Referrer Details &amp; Ledger</span>
                    <span>&rarr;</span>
                </a>

                <template x-if="moreModal && moreModal.status !== 'suspended'">
                    <div class="pt-2 border-t border-gray-100">
                        <template x-if="!confirmSuspend">
                            <button
                                type="button"
                                @click="confirmSuspend = true"
                                class="w-full px-4 py-2.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold hover:bg-rose-100 transition-colors"
                            >
                                Suspend Referrer
                            </button>
                        </template>

                        <template x-if="confirmSuspend">
                            <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl space-y-3">
                                <p class="text-xs font-semibold text-rose-900">
                                    Are you sure you want to suspend <strong x-text="moreModal?.name"></strong>? Their referral link will stop tracking new visits and orders.
                                </p>
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="confirmSuspend = false"
                                        class="px-3.5 py-2 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50"
                                    >
                                        Cancel
                                    </button>
                                    <form :action="moreModal?.actionUrl" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="suspended">
                                        <button type="submit" class="px-4 py-2 bg-rose-600 text-white rounded-lg text-xs font-bold hover:bg-rose-700 transition-colors">
                                            Confirm Suspend
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
