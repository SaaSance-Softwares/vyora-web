@extends('layouts.admin')
@section('header', 'Gift Cards')
@section('content')
@php
    $totalIssued   = \App\Models\GiftCard::count();
    $activeIssued  = \App\Models\GiftCard::whereIn('status', ['active', 'partially_used'])->count();
    $totalRevenue  = \App\Models\GiftCard::whereNotNull('purchased_by')->sum('amount');
    $totalRedeemed = \App\Models\GiftCard::sum('used_amount');
@endphp

<div class="w-full space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Gift Card Denominations</h1>
            <p class="text-sm text-gray-500 mt-0.5">Each denomination can be purchased by unlimited users — each purchase generates a unique code.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.online-store.gift-cards.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Denomination</span>
            </a>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Denominations</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($templates->total()) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Storefront templates</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Cards Issued</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($totalIssued) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ number_format($activeIssued) }} active / partial</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Revenue</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($totalRevenue, 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Purchased gift cards</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6m-5 0a3 3 0 110 6H9l3 3m-3-6h6m6 1a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Redeemed</p>
                <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($totalRedeemed, 0) }}</p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">Applied at checkout</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>

    {{-- Storefront Denominations Table --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h2 class="text-base font-bold text-gray-900">Storefront Denominations</h2>
            <span class="text-xs text-gray-500 font-medium">One denomination → unlimited unique purchases</span>
        </div>

        @if($templates->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Denomination / Name</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Validity</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-center">Cards Sold</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($templates as $template)
                            <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                <td class="py-4 px-4">
                                    <div class="text-sm font-black text-gray-900">₹{{ number_format($template->amount, 0) }}</div>
                                    @if($template->name)
                                        <div class="text-xs font-semibold text-gray-800 mt-0.5">{{ $template->name }}</div>
                                    @endif
                                    @if($template->description)
                                        <div class="text-[11px] text-gray-400 mt-0.5">{{ Str::limit($template->description, 70) }}</div>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    @if($template->validity_days)
                                        <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">{{ $template->validity_days }} days</span>
                                    @else
                                        <span class="text-xs text-gray-400 italic">No Expiry</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <span class="text-sm font-black text-gray-900">{{ number_format($template->issued_cards_count) }}</span>
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <form action="{{ route('admin.online-store.gift-cards.toggle', $template->id) }}" method="POST" class="inline-block">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider transition-colors {{ $template->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                            {{ $template->is_active ? 'Live' : 'Hidden' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.online-store.gift-cards.show', $template->id) }}"
                                           class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('admin.online-store.gift-cards.edit', $template->id) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                            Edit
                                        </a>
                                        @if($template->issued_cards_count === 0)
                                            <form action="{{ route('admin.online-store.gift-cards.destroy', $template->id) }}" method="POST" onsubmit="return confirm('Delete this denomination?')" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($templates->hasPages())
                <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                    {{ $templates->links() }}
                </div>
            @endif
        @else
            <div class="py-20 text-center">
                <svg class="w-12 h-12 mx-auto text-gray-400 opacity-30 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <p class="font-semibold text-gray-500">No gift card denominations yet.</p>
                <a href="{{ route('admin.online-store.gift-cards.create') }}" class="inline-block mt-3 text-xs font-bold text-gray-900 underline hover:text-black">Create your first denomination</a>
            </div>
        @endif
    </div>

    {{-- Recently Issued Cards Table --}}
    @if($recentCards->count() > 0)
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                <h2 class="text-base font-bold text-gray-900">Recently Issued Cards</h2>
                <span class="text-xs text-gray-500 font-medium">Latest {{ $recentCards->count() }} issued cards</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Card #</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">From Template</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Purchased By</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Assigned To</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Value</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Remaining</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($recentCards as $card)
                            @php $badge = $card->status_badge; @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                <td class="py-4 px-4">
                                    <div class="font-mono font-bold text-gray-900 text-xs tracking-wider">{{ $card->card_number }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $card->created_at->format('d M Y') }}</div>
                                </td>
                                <td class="py-4 px-4 text-xs font-semibold text-gray-800">
                                    {{ $card->template?->displayName() ?? ($card->type === 'direct' ? 'Direct (Admin)' : '—') }}
                                </td>
                                <td class="py-4 px-4">
                                    @if($card->purchaser)
                                        <div class="text-xs font-semibold text-gray-800">{{ $card->purchaser->name }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $card->purchaser->email }}</div>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    @if($card->recipient)
                                        <div class="text-xs font-semibold text-gray-800">{{ $card->recipient->name }}</div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Unassigned</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <span class="text-sm font-bold text-gray-900">₹{{ number_format($card->amount, 0) }}</span>
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <span class="text-sm font-bold {{ $card->remaining_amount > 0 ? 'text-emerald-600' : 'text-gray-400' }}">
                                        ₹{{ number_format($card->remaining_amount, 0) }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <a href="{{ route('admin.online-store.gift-cards.cards.show', $card->id) }}"
                                       class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
