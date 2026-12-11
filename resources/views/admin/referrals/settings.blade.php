@extends('layouts.admin')
@section('header', 'Refer & Earn Settings')

@section('content')
<div class="w-full space-y-6">
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.online-store.referrals.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-gray-500 hover:text-gray-900 transition-colors mb-1">
                &larr; Back to Refer &amp; Earn
            </a>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Program Settings</h1>
            <p class="text-sm text-gray-500 mt-0.5">Configure commission rates, return-window hold days, payout threshold, and allowed reward conversions.</p>
        </div>
    </div>

    <form action="{{ route('admin.online-store.referrals.settings.update') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left 2 Columns: Core Rules --}}
            <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl p-6 shadow-sm space-y-6">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Commission &amp; Payout Rules</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Define how much referrers earn and when their commissions unlock.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Default Commission Type</label>
                        <select name="commission_type" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                            <option value="percentage" {{ $settings['commission_type'] === 'percentage' ? 'selected' : '' }}>Percentage of Net Order (%)</option>
                            <option value="flat" {{ $settings['commission_type'] === 'flat' ? 'selected' : '' }}>Flat Amount ({{ $currencySymbol }})</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Default Commission Value</label>
                        <input type="number" step="0.01" min="0" name="commission_value" value="{{ $settings['commission_value'] }}" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Minimum Payout Threshold ({{ $currencySymbol }})</label>
                        <input type="number" step="1" min="1" name="payout_threshold" value="{{ $settings['payout_threshold'] }}" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                        <p class="text-[11px] text-gray-400 mt-1.5">Industry standard: {{ $currencySymbol }}500 minimum before converting.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Return &amp; Exchange Hold (Days)</label>
                        <input type="number" min="0" max="90" name="return_window_days" value="{{ $settings['return_window_days'] }}" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                        <p class="text-[11px] text-gray-400 mt-1.5">Days after delivery before commission becomes available.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">URL Attribution Window (Days)</label>
                        <input type="number" min="1" max="365" name="attribution_days" value="{{ $settings['attribution_days'] }}" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white">
                        <p class="text-[11px] text-gray-400 mt-1.5">How long the referral cookie remains active after click.</p>
                    </div>
                </div>
            </div>

            {{-- Right Column: Program Toggles & Redemption Options --}}
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm space-y-4 flex flex-col justify-between">
                <div class="space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Program Controls</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Toggle program availability and reward formats.</p>
                    </div>

                    <label class="flex items-start gap-3 p-3.5 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50/70 transition-colors">
                        <input type="checkbox" name="enabled" value="1" {{ $settings['enabled'] ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        <div>
                            <div class="text-xs font-bold text-gray-900">Enable Refer &amp; Earn</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Turns on URL tracking, order attribution, and user dashboards.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50/70 transition-colors">
                        <input type="checkbox" name="first_order_only" value="1" {{ $settings['first_order_only'] ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        <div>
                            <div class="text-xs font-bold text-gray-900">First Order Only</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Award commission only on the referred customer&apos;s first order.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50/70 transition-colors">
                        <input type="checkbox" name="allow_gift_card" value="1" {{ $settings['allow_gift_card'] ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        <div>
                            <div class="text-xs font-bold text-gray-900">Allow Gift Card Conversion</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Stacks cleanly with Vyora&apos;s auto-apply coupons at checkout.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50/70 transition-colors">
                        <input type="checkbox" name="allow_coupon" value="1" {{ $settings['allow_coupon'] ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        <div>
                            <div class="text-xs font-bold text-gray-900">Allow Coupon Conversion</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Generates a single-use fixed-amount coupon code.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50/70 transition-colors">
                        <input type="checkbox" name="allow_cashout" value="1" {{ $settings['allow_cashout'] ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        <div>
                            <div class="text-xs font-bold text-gray-900">Allow Cashout (UPI / Bank)</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Referrers submit payout requests using saved UPI &amp; Bank details.</div>
                        </div>
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-100">
                    <button type="submit" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                        Save Program Settings
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
