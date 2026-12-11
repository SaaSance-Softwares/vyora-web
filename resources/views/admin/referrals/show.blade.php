@extends('layouts.admin')
@section('header', 'Referrer Details')

@section('content')
<div class="w-full space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.online-store.referrals.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-gray-500 hover:text-gray-900 transition-colors mb-1">
                &larr; Back to Refer &amp; Earn
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $referrer->user?->name ?? 'Referrer' }}</h1>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold font-mono uppercase tracking-wide bg-gray-100 text-gray-700">{{ $referrer->referral_code }}</span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                Tracking URL: <code class="font-mono text-xs bg-gray-100 px-2 py-0.5 rounded-lg text-gray-800">{{ $referrer->tracking_url }}</code>
            </p>
        </div>

        <form
            action="{{ route('admin.online-store.referrals.commission', $referrer) }}"
            method="POST"
            x-data="{
                type: '{{ $referrer->commission_type ?? '' }}',
                customVal: '{{ $referrer->commission_value ?? '' }}',
                globalVal: '{{ $settings['commission_value'] }}'
            }"
            class="bg-white border border-gray-100 rounded-2xl p-3 shadow-sm flex flex-wrap items-center gap-2.5"
        >
            @csrf
            <select name="commission_type" x-model="type" class="px-3.5 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                <option value="">Global ({{ ucfirst($settings['commission_type']) }})</option>
                <option value="percentage">Percentage (%)</option>
                <option value="flat">Flat ({{ $currencySymbol }})</option>
            </select>
            <input
                type="number"
                step="0.01"
                min="0"
                name="commission_value"
                :value="type === '' ? globalVal : customVal"
                @input="if (type !== '') customVal = $event.target.value"
                :disabled="type === ''"
                placeholder="Enter rate"
                class="w-32 px-3.5 py-2 border border-gray-200 rounded-xl text-xs text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
            >
            <button type="submit" class="px-4 py-2 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">
                Save Rate
            </button>
        </form>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Link Visits</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($referrer->total_clicks) }}</p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">{{ number_format($referrer->unique_clicks) }} unique visitors</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"></path></svg>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Pending Hold</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($referrer->pending_balance, 2) }}</p>
                <p class="text-xs text-amber-600 font-semibold mt-1">In return window</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Available</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($referrer->available_balance, 2) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">Ready for conversion</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Redeemed</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($referrer->redeemed_balance, 2) }}</p>
                <p class="text-xs text-gray-500 font-semibold mt-1 uppercase">Status: {{ $referrer->status }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v1"></path></svg>
            </div>
        </div>
    </div>

    {{-- Commissions Table --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-base font-bold text-gray-900">Referred Orders &amp; Return-Window Hold</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Order</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Buyer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Net Order</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Commission</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Return Window Unlock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($commissions as $c)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="py-4 px-4 text-sm font-bold font-mono text-gray-900">{{ $c->order?->order_number ?? 'ORD-'.$c->order_id }}</td>
                            <td class="py-4 px-4 text-xs font-semibold text-gray-700">{{ $c->referredUser?->name ?? 'Guest' }}</td>
                            <td class="py-4 px-4 text-right text-sm text-gray-700">{{ $currencySymbol }}{{ number_format($c->order_net_amount, 2) }}</td>
                            <td class="py-4 px-4 text-right text-sm font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($c->commission_amount, 2) }}</td>
                            <td class="py-4 px-4 text-center">
                                @php
                                    $cBadge = match($c->status) {
                                        'available' => 'bg-emerald-100 text-emerald-800',
                                        'hold_return_window' => 'bg-amber-100 text-amber-800',
                                        'cancelled' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $cBadge }}">{{ str_replace('_', ' ', $c->status) }}</span>
                            </td>
                            <td class="py-4 px-4 text-xs text-gray-600">
                                @if($c->status === 'hold_return_window' && $c->eligible_at)
                                    Unlocks {{ $c->eligible_at->format('d M Y, h:i A') }}
                                @elseif($c->status === 'available' && $c->unlocked_at)
                                    Unlocked {{ $c->unlocked_at->format('d M Y') }}
                                @elseif($c->status === 'cancelled')
                                    {{ $c->cancellation_reason }}
                                @else
                                    Awaiting delivery
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-gray-500 text-xs font-semibold">No referred orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($commissions->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">{{ $commissions->links() }}</div>
        @endif
    </div>

    {{-- Redemptions Table --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-base font-bold text-gray-900">Payout &amp; Conversion History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Reward Type</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Code</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($redemptions as $r)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="py-4 px-4 text-xs text-gray-600">{{ $r->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700">
                                    {{ str_replace('_', ' ', $r->reward_type) }}
                                </span>
                            </td>
                            <td class="py-4 px-4"><code class="text-xs font-mono bg-gray-100 px-2.5 py-1 rounded-lg text-gray-800">{{ $r->reward_code }}</code></td>
                            <td class="py-4 px-4 text-right text-sm font-bold text-emerald-600">{{ $currencySymbol }}{{ number_format($r->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-12 text-center text-gray-500 text-xs font-semibold">No redemptions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
