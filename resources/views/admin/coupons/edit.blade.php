@extends('layouts.admin')

@section('header', 'Edit Coupon')

@section('content')
@php
    $currentType = old('type', $coupon->type);
    $currentChannel = old('channel', $coupon->channel ?? 'both');
    $hasOld = session()->hasOldInput();
    $isActive = $hasOld ? (bool) old('is_active') : (bool) $coupon->is_active;
    $isMagic = $hasOld ? (bool) old('is_default_magic') : (bool) $coupon->is_default_magic;
    $showPdp = $hasOld ? (bool) old('show_on_product_page') : (bool) $coupon->show_on_product_page;
    $showCheckout = $hasOld ? (bool) old('show_on_checkout_page') : (bool) $coupon->show_on_checkout_page;
    $isMilestone = $hasOld ? (bool) old('is_milestone') : (bool) $coupon->is_milestone;
    $excludeSale = $hasOld ? (bool) old('exclude_sale_items') : (bool) $coupon->exclude_sale_items;
    $firstTimeOnly = $hasOld ? (bool) old('first_time_users_only') : (bool) $coupon->first_time_users_only;
    $canCombine = $hasOld ? (bool) old('can_combine') : (bool) $coupon->can_combine;
@endphp

<div class="w-full space-y-6 pb-12">
    <form id="coupon-edit-form" action="{{ route('admin.online-store.coupons.update', $coupon->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">Edit Coupon: <span class="font-mono">{{ $coupon->code }}</span></h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $coupon->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700">
                        {{ strtoupper($coupon->channel ?? 'both') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-0.5">Modify discount rules, eligibility criteria, visibility, and schedule limits.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.online-store.coupons.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Coupons</span>
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Update Coupon</span>
                </button>
            </div>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider mb-1.5">Please fix the following errors</p>
                <ul class="list-disc list-inside text-xs space-y-1 font-medium">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            {{-- Left 2 Columns --}}
            <div class="xl:col-span-2 space-y-6">
                {{-- Coupon Identification --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-gray-900">Coupon Identification</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Code, internal campaign label, and sales channel scope.</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="code" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Coupon Code <span class="text-rose-500">*</span></label>
                                <input id="code" type="text" name="code" value="{{ old('code', $coupon->code) }}" required
                                       class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                            <div>
                                <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Campaign Name</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $coupon->name) }}"
                                       placeholder="e.g. Winter Sale 2026"
                                       class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                        </div>
                        <div>
                            <label for="channel" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Applicable Channel</label>
                            <select id="channel" name="channel"
                                    class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                <option value="both" {{ $currentChannel === 'both' ? 'selected' : '' }}>Both (Online Store &amp; POS Offline)</option>
                                <option value="online" {{ $currentChannel === 'online' ? 'selected' : '' }}>Online Only (Storefront checkout)</option>
                                <option value="offline" {{ $currentChannel === 'offline' ? 'selected' : '' }}>Offline Only (POS Terminal)</option>
                            </select>
                            <p class="text-xs text-gray-400 mt-1.5">Restrict where this coupon can be redeemed.</p>
                        </div>
                    </div>
                </div>

                {{-- Discount Rules --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Discount Rules</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Configure discount calculation, percentage cap, or BOGO tiers.</p>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="type" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Discount Type</label>
                                <select name="type" id="type" onchange="toggleType()"
                                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                    <option value="percentage" {{ $currentType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                    <option value="fixed" {{ $currentType === 'fixed' ? 'selected' : '' }}>Fixed Amount (₹)</option>
                                    <option value="free_shipping" {{ $currentType === 'free_shipping' ? 'selected' : '' }}>Free Shipping</option>
                                    <option value="bogo" {{ $currentType === 'bogo' ? 'selected' : '' }}>Buy X Get Y (BOGO)</option>
                                </select>
                            </div>
                            <div id="val-wrap" class="{{ in_array($currentType, ['bogo', 'free_shipping']) ? 'hidden' : '' }}">
                                <label for="discount_amount" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Discount Value</label>
                                <input type="number" step="0.01" name="discount_amount" id="discount_amount"
                                       value="{{ old('discount_amount', $coupon->discount_amount) }}"
                                       class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                        </div>

                        {{-- Upto / Max Discount Cap (only for Percentage type) --}}
                        <div id="upto-wrap" class="{{ $currentType === 'percentage' ? '' : 'hidden' }} p-4 bg-amber-50/70 rounded-xl border border-amber-200 space-y-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800">Upto / Max Discount Cap</h3>
                                <p class="text-xs text-amber-700 mt-0.5">Limit the maximum discount granted, e.g. <span class="font-bold">50% OFF upto ₹80</span>.</p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                                <div>
                                    <label for="max_discount_amount" class="block text-[11px] font-bold uppercase tracking-wider text-amber-800 mb-1.5">Max Discount Amount (₹)</label>
                                    <input type="number" step="0.01" min="0" name="max_discount_amount" id="max_discount_amount"
                                           placeholder="e.g. 80"
                                           value="{{ old('max_discount_amount', $coupon->max_discount_amount) }}"
                                           oninput="updatePreview()"
                                           class="w-full px-3.5 py-2.5 border border-amber-300 bg-white rounded-xl text-sm placeholder-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent">
                                </div>
                                <div>
                                    <div id="upto-badge" class="text-xs font-bold text-amber-800 bg-amber-100 border border-amber-200 rounded-xl px-4 py-2.5 text-center">
                                        {{ $coupon->max_discount_amount ? 'Upto ₹' . $coupon->max_discount_amount : 'Max cap not set' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- BOGO Configuration --}}
                        <div id="bogo-wrap" class="{{ $currentType === 'bogo' ? '' : 'hidden' }} p-4 bg-gray-50/70 rounded-xl border border-gray-200 space-y-4">
                            <h3 class="text-[11px] font-bold uppercase tracking-wider text-gray-500">BOGO Configuration</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="bogo_buy_qty" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Buy Qty (X)</label>
                                    <input id="bogo_buy_qty" type="number" name="bogo_buy_qty" value="{{ old('bogo_buy_qty', $coupon->bogo_buy_qty) }}"
                                           class="w-full px-3.5 py-2.5 border border-gray-200 bg-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                </div>
                                <div>
                                    <label for="bogo_get_qty" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Get Qty (Y)</label>
                                    <input id="bogo_get_qty" type="number" name="bogo_get_qty" value="{{ old('bogo_get_qty', $coupon->bogo_get_qty) }}"
                                           class="w-full px-3.5 py-2.5 border border-gray-200 bg-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                </div>
                                <div>
                                    <label for="bogo_max_discount" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Max Disc (₹)</label>
                                    <input id="bogo_max_discount" type="number" step="0.01" name="bogo_max_discount" value="{{ old('bogo_max_discount', $coupon->bogo_max_discount) }}"
                                           class="w-full px-3.5 py-2.5 border border-gray-200 bg-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Eligibility & Restrictions --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Eligibility &amp; Restrictions</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Minimum cart thresholds and customer/item rules.</p>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-5">
                            <div>
                                <label for="min_cart_value" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Min Spend (₹)</label>
                                <input id="min_cart_value" type="number" step="0.01" name="min_cart_value" value="{{ old('min_cart_value', $coupon->min_cart_value) }}"
                                       placeholder="0.00"
                                       class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                            <div>
                                <label for="min_item_quantity" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Min Item Qty</label>
                                <input id="min_item_quantity" type="number" name="min_item_quantity" value="{{ old('min_item_quantity', $coupon->min_item_quantity) }}"
                                       placeholder="1"
                                       class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                        </div>
                        <div class="space-y-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Rule Flags</p>
                            <label class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:bg-gray-50/70 transition-colors cursor-pointer">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">Exclude Sale Items</span>
                                    <span class="block text-xs text-gray-500">Skip discounted products in cart</span>
                                </div>
                                <input type="checkbox" name="exclude_sale_items" value="1" {{ $excludeSale ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                            </label>
                            <label class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:bg-gray-50/70 transition-colors cursor-pointer">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">New Customers Only</span>
                                    <span class="block text-xs text-gray-500">Restrict to first-time buyers</span>
                                </div>
                                <input type="checkbox" name="first_time_users_only" value="1" {{ $firstTimeOnly ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                            </label>
                            <label class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:bg-gray-50/70 transition-colors cursor-pointer">
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">Allow Stacking</span>
                                    <span class="block text-xs text-gray-500">Can be combined with other offers</span>
                                </div>
                                <input type="checkbox" name="can_combine" value="1" {{ $canCombine ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Sidebar Column --}}
            <div class="space-y-6">
                {{-- Visibility & Status --}}
                <div class="bg-gray-900 rounded-2xl shadow-sm p-6 text-white space-y-5">
                    <div class="border-b border-gray-800 pb-3.5 flex items-center justify-between">
                        <h2 class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Visibility &amp; Placement</h2>
                    </div>

                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="text-sm font-bold">Active Status</span>
                        <div class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $isActive ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-700 rounded-full peer peer-checked:bg-green-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </div>
                    </label>

                    <div class="space-y-3 pt-1">
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-gray-200">
                            <input type="checkbox" name="is_default_magic" value="1" {{ $isMagic ? 'checked' : '' }} class="h-4 w-4 rounded bg-gray-800 border-gray-700 text-emerald-500 focus:ring-0">
                            <span>Auto-Apply (Magic)</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-gray-200">
                            <input type="checkbox" name="show_on_product_page" value="1" {{ $showPdp ? 'checked' : '' }} class="h-4 w-4 rounded bg-gray-800 border-gray-700 text-emerald-500 focus:ring-0">
                            <span>Show on Product Page (PDP)</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-gray-200">
                            <input type="checkbox" name="show_on_checkout_page" value="1" {{ $showCheckout ? 'checked' : '' }} class="h-4 w-4 rounded bg-gray-800 border-gray-700 text-emerald-500 focus:ring-0">
                            <span>Show on Checkout</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer p-3 rounded-xl bg-amber-500/15 border border-amber-400/30">
                            <input type="checkbox" name="is_milestone" value="1" {{ $isMilestone ? 'checked' : '' }} class="h-4 w-4 rounded bg-gray-800 border-amber-400/50 text-amber-400 focus:ring-0">
                            <span class="text-xs font-bold text-amber-300">Milestone Coupon (Timeline Tier)</span>
                        </label>
                    </div>
                </div>

                {{-- Usage Data & Limits --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-sm font-bold text-gray-900">Usage Data &amp; Limits</h2>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="flex items-center justify-between p-4 bg-gray-50/70 rounded-xl border border-gray-100">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Redemptions</p>
                                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($coupon->times_used ?? 0) }}</p>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            </div>
                        </div>
                        <div>
                            <label for="usage_limit" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Global Usage Limit</label>
                            <input id="usage_limit" type="number" min="0" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}"
                                   placeholder="Unlimited"
                                   class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            <p class="text-[11px] text-gray-400 mt-1">Leave blank or enter 0 for unlimited.</p>
                        </div>
                        <div>
                            <label for="usage_limit_per_user" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Per User Limit</label>
                            <input id="usage_limit_per_user" type="number" min="0" name="usage_limit_per_user" value="{{ old('usage_limit_per_user', $coupon->usage_limit_per_user) }}"
                                   placeholder="Unlimited"
                                   class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            <p class="text-[11px] text-gray-400 mt-1">Leave blank or enter 0 for unlimited.</p>
                        </div>
                    </div>
                </div>

                {{-- Duration --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-sm font-bold text-gray-900">Duration</h2>
                    </div>
                    <div class="p-6 space-y-5">
                        <div>
                            <label for="starts_at" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Start Date</label>
                            <input id="starts_at" type="datetime-local" name="starts_at"
                                   value="{{ old('starts_at', $coupon->starts_at ? $coupon->starts_at->format('Y-m-d\TH:i') : '') }}"
                                   class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        </div>
                        <div>
                            <label for="expires_at" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">End Date</label>
                            <input id="expires_at" type="datetime-local" name="expires_at"
                                   value="{{ old('expires_at', $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '') }}"
                                   class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Danger Zone (separate form outside PUT form) --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-gray-900">Delete Coupon</h3>
            <p class="text-xs text-gray-500 mt-0.5">Permanently remove <span class="font-mono font-bold">{{ $coupon->code }}</span>. Existing order records remain intact.</p>
        </div>
        <form action="{{ route('admin.online-store.coupons.destroy', $coupon->id) }}" method="POST" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">
                Delete Coupon
            </button>
        </form>
    </div>
</div>

<script>
    function toggleType() {
        const t = document.getElementById('type').value;
        const b = document.getElementById('bogo-wrap');
        const v = document.getElementById('val-wrap');
        const upto = document.getElementById('upto-wrap');
        b.classList.toggle('hidden', t !== 'bogo');
        v.classList.toggle('hidden', t === 'bogo' || t === 'free_shipping');
        upto.classList.toggle('hidden', t !== 'percentage');
        updatePreview();
    }
    function updatePreview() {
        const pct = document.getElementById('discount_amount')?.value;
        const cap = document.getElementById('max_discount_amount')?.value;
        const badge = document.getElementById('upto-badge');
        if (!badge) return;
        if (pct && cap) {
            badge.textContent = pct + '% OFF upto ₹' + cap;
            badge.className = 'text-xs font-bold text-emerald-800 bg-emerald-100 border border-emerald-200 rounded-xl px-4 py-2.5 text-center';
        } else if (pct) {
            badge.textContent = pct + '% OFF (no cap)';
            badge.className = 'text-xs font-bold text-amber-800 bg-amber-100 border border-amber-200 rounded-xl px-4 py-2.5 text-center';
        } else {
            badge.textContent = 'Max cap not set';
            badge.className = 'text-xs font-bold text-amber-800 bg-amber-100 border border-amber-200 rounded-xl px-4 py-2.5 text-center';
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        const da = document.getElementById('discount_amount');
        if (da) da.addEventListener('input', updatePreview);
        updatePreview();
    });
</script>
@endsection
