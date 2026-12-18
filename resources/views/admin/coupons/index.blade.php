@extends('layouts.admin')

@section('header', 'Coupons & Promotions')

@section('content')
@php
    $currencySymbol = \App\Models\ThemeSetting::storeCurrency()['symbol'];
@endphp
<div class="w-full space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Discount Campaigns</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage discount coupons, milestone promotions, and promo codes.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.online-store.coupons.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <span>+</span> Create Coupon
            </a>
        </div>
    </div>

    {{-- Coupon List --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        @if($coupons->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Coupon Code</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Discount</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-center">Usage</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Expiry Date</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($coupons as $coupon)
                            <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                <td class="py-4 px-4">
                                    <div class="text-sm font-bold font-mono text-gray-900">{{ $coupon->code }}</div>
                                    <div class="text-[11px] text-gray-500 font-semibold uppercase tracking-wider mt-0.5">{{ $coupon->name ?: 'Standard' }}</div>
                                    @if($coupon->is_milestone)
                                        <div class="mt-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">Milestone (Min {{ $currencySymbol }}{{ number_format($coupon->min_cart_value) }})</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    @if($coupon->type === 'percentage')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-blue-100 text-blue-800">{{ $coupon->discount_amount }}% OFF</span>
                                    @elseif($coupon->type === 'fixed')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">{{ $currencySymbol }}{{ $coupon->discount_amount }} OFF</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-purple-100 text-purple-700">{{ ucfirst($coupon->type) }}</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <div class="text-sm font-bold text-gray-900">{{ $coupon->computed_times_used ?? $coupon->times_used ?? 0 }} <span class="text-gray-400 text-xs font-normal">/ {{ $coupon->usage_limit ?: '∞' }}</span></div>
                                </td>
                                <td class="py-4 px-4">
                                    @if($coupon->expires_at)
                                        <div class="text-xs font-semibold text-gray-800">{{ $coupon->expires_at->format('d M Y') }}</div>
                                        <div class="text-[11px] {{ $coupon->expires_at->isPast() ? 'text-rose-600 font-semibold' : 'text-gray-400' }}">
                                            {{ $coupon->expires_at->format('h:i A') }} ({{ $coupon->expires_at->diffForHumans() }})
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">No expiry</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    @if(!$coupon->is_active)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-700">Inactive</span>
                                    @elseif($coupon->expires_at && $coupon->expires_at->isPast())
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-rose-100 text-rose-800">Expired</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">Active</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.online-store.coupons.edit', $coupon->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">Edit</a>
                                        <form action="{{ route('admin.online-store.coupons.destroy', $coupon->id) }}" method="POST" onsubmit="return confirm('Delete coupon?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($coupons->hasPages())
                <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                    {{ $coupons->links() }}
                </div>
            @endif
        @else
            <div class="p-12 text-center text-gray-400 italic">
                No active coupons found.
            </div>
        @endif
    </div>
</div>
@endsection
