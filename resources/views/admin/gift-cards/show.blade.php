@extends('layouts.admin')
@section('header', 'Gift Card Denomination Details')
@section('content')
<div class="w-full space-y-6 pb-12">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-black tracking-tight text-gray-900 font-mono">
                    {{ $giftCard->name ?? '₹' . number_format($giftCard->amount, 0) . ' Gift Card' }}
                </h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $giftCard->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                    {{ $giftCard->is_active ? 'Live on Store' : 'Hidden' }}
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">Created {{ $giftCard->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.online-store.gift-cards.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Gift Cards</span>
            </a>
            <a href="{{ route('admin.online-store.gift-cards.edit', $giftCard->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Edit Template</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        {{-- LEFT: Core Details --}}
        <div class="xl:col-span-1 space-y-6">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                    <h2 class="text-sm font-bold text-gray-900">Template Details</h2>
                </div>
                <div class="p-6 space-y-5">
                    @if($giftCard->background_image)
                        <div class="rounded-xl overflow-hidden border border-gray-100 h-36">
                            <img src="{{ url($giftCard->background_image) }}" alt="{{ $giftCard->name ?? 'Gift Card' }}" class="w-full h-full object-cover">
                        </div>
                    @endif

                    <div class="p-4 bg-gray-50/70 rounded-xl border border-gray-100">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</p>
                        <p class="text-2xl font-black text-gray-900 mt-1">₹{{ number_format($giftCard->amount, 0) }}</p>
                    </div>

                    <div class="space-y-3.5 text-sm">
                        <div>
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Display Name</p>
                            <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $giftCard->name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Validity</p>
                            <p class="text-xs font-semibold text-gray-800 mt-0.5">{{ $giftCard->validity_days ? $giftCard->validity_days . ' days' : 'No Expiry' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Created By</p>
                            <p class="text-xs font-semibold text-gray-800 mt-0.5">{{ $giftCard->creator?->name ?? '—' }}</p>
                        </div>
                        @if($giftCard->description)
                            <div>
                                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Description</p>
                                <p class="text-xs text-gray-600 mt-0.5">{{ $giftCard->description }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-gray-100">
                        <form action="{{ route('admin.online-store.gift-cards.toggle', $giftCard->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="w-full px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                                {{ $giftCard->is_active ? 'Hide from Store' : 'Publish to Store' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT: Issued Cards --}}
        <div class="xl:col-span-2">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900">Issued Cards ({{ number_format($issuedCards->total()) }})</h2>
                </div>

                @if($issuedCards->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70">
                                    <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Card #</th>
                                    <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Purchaser</th>
                                    <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Assigned To</th>
                                    <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($issuedCards as $card)
                                    @php $badge = $card->status_badge; @endphp
                                    <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                        <td class="py-4 px-4">
                                            <div class="font-mono font-bold text-gray-900 text-xs tracking-wider">{{ $card->card_number }}</div>
                                            <div class="text-[11px] text-gray-400 mt-0.5">{{ $card->created_at->format('d M Y') }}</div>
                                        </td>
                                        <td class="py-4 px-4">
                                            @if($card->purchaser)
                                                <div class="text-xs font-semibold text-gray-800">{{ $card->purchaser->name }}</div>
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
                    @if($issuedCards->hasPages())
                        <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                            {{ $issuedCards->links() }}
                        </div>
                    @endif
                @else
                    <div class="py-20 text-center">
                        <svg class="w-12 h-12 mx-auto text-gray-400 opacity-30 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <p class="font-semibold text-gray-500">No cards have been issued from this template yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
