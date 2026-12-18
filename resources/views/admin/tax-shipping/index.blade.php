@extends('layouts.admin')

@section('header', 'Tax and Shipping Settings')

@section('content')
@php
    $currencySymbol = \App\Models\ThemeSetting::storeCurrency()['symbol'];
@endphp

<div class="w-full space-y-6">
    <form action="{{ route('admin.online-store.tax-shipping.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Tax & Shipping</h1>
                <p class="text-sm text-gray-500 mt-0.5">Configure global tax calculation, prepaid shipping rules, and Cash on Delivery (COD) policies.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    Save Configuration
                </button>
            </div>
        </div>

        {{-- SOP Category Tabs --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-1" id="tabs">
            <button type="button" onclick="switchTab('tax')" id="tab-btn-tax"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-gray-900 text-white border-gray-900 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-white"></span>
                <span>Tax Settings</span>
            </button>
            <button type="button" onclick="switchTab('shipping')" id="tab-btn-shipping"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-white text-gray-600 border-gray-200 hover:bg-gray-50">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                <span>Shipping Rules & COD</span>
            </button>
        </div>

        {{-- Tax Tab Content --}}
        <div id="tab-content-tax" class="space-y-6">
            {{-- Global Tax Card --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-gray-100">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Global Tax Configuration</h2>
                        <p class="text-xs text-gray-500 mt-0.5">If disabled, taxes will not be calculated or shown during checkout.</p>
                    </div>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                        <span class="text-xs font-bold text-gray-700">Enable Taxes</span>
                        <input type="hidden" name="is_tax_enabled" value="0">
                        <div class="relative inline-flex items-center">
                            <input type="checkbox" name="is_tax_enabled" value="1" {{ ($settings['is_tax_enabled'] ?? '1') == '1' ? 'checked' : '' }} onchange="toggleTaxSettings(this.checked)" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </div>
                    </label>
                </div>

                <div id="tax-settings-container" class="space-y-6" style="display: {{ ($settings['is_tax_enabled'] ?? '1') == '1' ? 'block' : 'none' }}">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Tax Display Name (e.g. GST, VAT)</label>
                            <input type="text" name="tax_label" value="{{ $settings['tax_label'] ?? 'Tax' }}"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent" placeholder="Tax">
                            <p class="text-xs text-gray-500 mt-1.5">Shown to customers in cart and checkout summaries.</p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Store Tax Number (Optional)</label>
                            <input type="text" name="store_tax_number" value="{{ $settings['store_tax_number'] ?? '' }}"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent" placeholder="e.g. 22AAAAA0000A1Z5">
                            <p class="text-xs text-gray-500 mt-1.5">Your registered business tax ID (printed on invoices).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Tax Pricing Mode</label>
                            <select name="tax_inclusion" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                <option value="include" {{ ($settings['tax_inclusion'] ?? '') === 'include' ? 'selected' : '' }}>Prices include tax</option>
                                <option value="exclude" {{ ($settings['tax_inclusion'] ?? '') === 'exclude' ? 'selected' : '' }}>Prices exclude tax</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Shipping Tax Rate (%)</label>
                            <input type="number" step="0.01" name="shipping_tax_rate" value="{{ $settings['shipping_tax_rate'] ?? '18' }}"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent" placeholder="e.g. 18">
                            <p class="text-xs text-gray-500 mt-1.5">The tax rate applied to shipping charges.</p>
                        </div>
                    </div>

                    <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-bold text-gray-900">Show Tax in Cart & Checkout</p>
                            <p class="text-xs text-gray-500 mt-0.5">If disabled, the separate tax row is hidden from the frontend order summary.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="show_tax_in_cart_checkout" value="0">
                            <input type="checkbox" name="show_tax_in_cart_checkout" value="1" {{ ($settings['show_tax_in_cart_checkout'] ?? '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </label>
                    </div>

                    {{-- Tax Rates --}}
                    <div class="pt-4 border-t border-gray-100 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Tax Rates</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Define the tax slabs available to assign to your products.</p>
                            </div>
                            <button type="button" onclick="addTaxRow()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm shrink-0">
                                + Add Tax Rate
                            </button>
                        </div>

                        <div class="space-y-3" id="tax-container">
                            @foreach($settings['taxes'] as $index => $tax)
                            <div class="flex items-end gap-3 bg-gray-50/70 border border-gray-100 rounded-xl p-3.5 tax-row" data-id="{{ $tax['id'] }}">
                                <input type="hidden" name="taxes[{{ $index }}][id]" value="{{ $tax['id'] }}">
                                <div class="flex-1">
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Tax Name</label>
                                    <input type="text" name="taxes[{{ $index }}][name]" value="{{ $tax['name'] }}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="e.g. GST 5%">
                                </div>
                                <div class="w-36">
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Rate (%)</label>
                                    <input type="number" step="0.01" name="taxes[{{ $index }}][rate]" value="{{ $tax['rate'] }}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="5.0">
                                </div>
                                <button type="button" onclick="this.closest('.tax-row').remove()" class="px-3 py-2 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">
                                    Remove
                                </button>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Shipping Tab Content --}}
        <div id="tab-content-shipping" class="hidden space-y-6">
            {{-- Universal Order Limits --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Universal Order Value Cap</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Set a maximum total order value allowed per order across all payment methods (Prepaid & COD). Leave empty or 0 for unlimited.</p>
                    </div>
                    <div class="w-full md:w-64 shrink-0">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Max Order Value ({{ $currencySymbol }})</label>
                        <input type="number" step="0.01" min="0" name="max_order_amount" value="{{ $settings['max_order_amount'] ?? '' }}"
                            class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                            placeholder="e.g. 50000 (Unlimited)">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                {{-- Prepaid Orders Card --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 space-y-5">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Prepaid Orders</h3>
                                <p class="text-xs text-gray-500">Shipping & discount rules for online payments</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-indigo-100 text-indigo-800">
                            Online
                        </span>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Shipping Type</label>
                            <select name="shipping_rules[prepaid][type]" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900" onchange="toggleShippingFields('prepaid', this.value)">
                                <option value="free" {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'free' ? 'selected' : '' }}>Free Shipping</option>
                                <option value="included" {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'included' ? 'selected' : '' }}>Included</option>
                                <option value="flat" {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'flat' ? 'selected' : '' }}>Flat Rate</option>
                                <option value="tiered" {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'tiered' ? 'selected' : '' }}>Order Value Based (Tiered)</option>
                            </select>
                        </div>

                        <div class="flat-fields-prepaid" style="display: {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'flat' ? 'block' : 'none' }}">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Shipping Fee ({{ $currencySymbol }})</label>
                            <input type="number" name="shipping_rules[prepaid][fee]" value="{{ $settings['shipping_rules']['prepaid']['fee'] ?? '' }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                        </div>

                        <div class="tiered-fields-prepaid bg-gray-50/70 border border-gray-100 p-4 rounded-xl space-y-3" style="display: {{ ($settings['shipping_rules']['prepaid']['type'] ?? '') === 'tiered' ? 'block' : 'none' }}">
                            <div class="flex items-center justify-between">
                                <label class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Tier Rules (Up to Order Value → Fee)</label>
                                <button type="button" onclick="addTierRow('prepaid')" class="px-2.5 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">+ Add Tier</button>
                            </div>
                            <div id="prepaid-tiers-container" class="space-y-2">
                                @php $prepaidTiers = $settings['shipping_rules']['prepaid']['tiers'] ?? []; @endphp
                                @if(empty($prepaidTiers))
                                    <div class="flex items-center gap-2.5 tier-row">
                                        <div class="flex items-center gap-2 flex-1">
                                            <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                            <input type="number" name="shipping_rules[prepaid][tiers][0][up_to]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 599">
                                        </div>
                                        <div class="flex items-center gap-2 flex-1">
                                            <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Fee {{ $currencySymbol }}</span>
                                            <input type="number" name="shipping_rules[prepaid][tiers][0][fee]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 80">
                                        </div>
                                        <button type="button" onclick="this.closest('.tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                    </div>
                                @else
                                    @foreach($prepaidTiers as $i => $tier)
                                    <div class="flex items-center gap-2.5 tier-row">
                                        <div class="flex items-center gap-2 flex-1">
                                            <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                            <input type="number" name="shipping_rules[prepaid][tiers][{{$i}}][up_to]" value="{{ $tier['up_to'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 599">
                                        </div>
                                        <div class="flex items-center gap-2 flex-1">
                                            <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Fee {{ $currencySymbol }}</span>
                                            <input type="number" name="shipping_rules[prepaid][tiers][{{$i}}][fee]" value="{{ $tier['fee'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 80">
                                        </div>
                                        <button type="button" onclick="this.closest('.tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                    </div>
                                    @endforeach
                                @endif
                            </div>
                            <p class="text-[11px] text-gray-400">Example: "Up to 599" → "Fee 80", then "Up to 99999" → "Fee 0" (Free above 599).</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Prepaid Discount (Optional)</label>
                            <div class="flex gap-2">
                                <select name="shipping_rules[prepaid][discount_type]" class="w-1/3 px-3 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900">
                                    <option value="none" {{ ($settings['shipping_rules']['prepaid']['discount_type'] ?? 'none') === 'none' ? 'selected' : '' }}>None</option>
                                    <option value="percent" {{ ($settings['shipping_rules']['prepaid']['discount_type'] ?? '') === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
                                    <option value="flat" {{ ($settings['shipping_rules']['prepaid']['discount_type'] ?? '') === 'flat' ? 'selected' : '' }}>Flat Amount ({{ $currencySymbol }})</option>
                                </select>
                                <input type="number" step="0.01" name="shipping_rules[prepaid][discount_value]" value="{{ $settings['shipping_rules']['prepaid']['discount_value'] ?? '' }}" class="flex-1 px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="Discount value">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Description / Notes</label>
                            <textarea name="shipping_rules[prepaid][notes]" rows="2" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="e.g. Free shipping on all prepaid orders">{{ $settings['shipping_rules']['prepaid']['notes'] ?? '' }}</textarea>
                        </div>

                        <div class="border-t border-gray-100 pt-4 space-y-3">
                            <div>
                                <h4 class="text-sm font-bold text-gray-900">Order Action Fees (%)</h4>
                                <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">Return & exchange fees are calculated as a percentage of the base Order Value. Cancel fees apply during Pending/Processing.</p>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Cancel (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[prepaid][cancel_fee]" value="{{ $settings['shipping_rules']['prepaid']['cancel_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Return (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[prepaid][return_fee]" value="{{ $settings['shipping_rules']['prepaid']['return_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Exchange (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[prepaid][exchange_fee]" value="{{ $settings['shipping_rules']['prepaid']['exchange_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- COD Orders Card --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 space-y-5">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900">COD Orders</h3>
                                <p class="text-xs text-gray-500">Cash on Delivery shipping & partial upfront rules</p>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                            <span class="text-xs font-bold text-gray-700">Enable COD</span>
                            <input type="hidden" name="shipping_rules[cod][enabled]" value="0">
                            <div class="relative inline-flex items-center">
                                <input type="checkbox" name="shipping_rules[cod][enabled]" value="1" class="sr-only peer" {{ ($settings['shipping_rules']['cod']['enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                            </div>
                        </label>
                    </div>

                    <div class="space-y-5">
                        {{-- 1. COD Shipping Fee --}}
                        <div class="space-y-4">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">1. COD Shipping Fee</h4>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Shipping Type</label>
                                <select name="shipping_rules[cod][type]" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900" onchange="toggleShippingFields('cod', this.value)">
                                    <option value="free" {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'free' ? 'selected' : '' }}>Free Shipping</option>
                                    <option value="included" {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'included' ? 'selected' : '' }}>Included</option>
                                    <option value="flat" {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'flat' ? 'selected' : '' }}>Flat Rate</option>
                                    <option value="tiered" {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'tiered' ? 'selected' : '' }}>Order Value Based (Tiered)</option>
                                </select>
                            </div>

                            <div class="flat-fields-cod" style="display: {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'flat' ? 'block' : 'none' }}">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Shipping Fee ({{ $currencySymbol }})</label>
                                <input type="number" name="shipping_rules[cod][fee]" value="{{ $settings['shipping_rules']['cod']['fee'] ?? '' }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                            </div>

                            <div class="tiered-fields-cod bg-gray-50/70 border border-gray-100 p-4 rounded-xl space-y-3" style="display: {{ ($settings['shipping_rules']['cod']['type'] ?? '') === 'tiered' ? 'block' : 'none' }}">
                                <div class="flex items-center justify-between">
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Tier Rules (Up to Order Value → Fee)</label>
                                    <button type="button" onclick="addTierRow('cod')" class="px-2.5 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">+ Add Tier</button>
                                </div>
                                <div id="cod-tiers-container" class="space-y-2">
                                    @php $codTiers = $settings['shipping_rules']['cod']['tiers'] ?? []; @endphp
                                    @if(empty($codTiers))
                                        <div class="flex items-center gap-2.5 tier-row">
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][tiers][0][up_to]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 599">
                                            </div>
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Fee {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][tiers][0][fee]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 80">
                                            </div>
                                            <button type="button" onclick="this.closest('.tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                        </div>
                                    @else
                                        @foreach($codTiers as $i => $tier)
                                        <div class="flex items-center gap-2.5 tier-row">
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][tiers][{{$i}}][up_to]" value="{{ $tier['up_to'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 599">
                                            </div>
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Fee {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][tiers][{{$i}}][fee]" value="{{ $tier['fee'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 80">
                                            </div>
                                            <button type="button" onclick="this.closest('.tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                        </div>
                                        @endforeach
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-400">Example: "Up to 599" → "Fee 80", then "Up to 999" → "Fee 100".</p>
                            </div>
                        </div>

                        {{-- 2. COD Rules & Partial Upfront Payment --}}
                        <div class="border-t border-gray-100 pt-4 space-y-4">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">2. COD Rules & Partial Upfront Payment</h4>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Minimum Order Amount for COD ({{ $currencySymbol }})</label>
                                <input type="number" name="shipping_rules[cod][min_order_amount]" value="{{ $settings['shipping_rules']['cod']['min_order_amount'] ?? '' }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="Leave empty for no minimum">
                                <p class="text-[11px] text-gray-400 mt-1">Orders below this amount will only show prepaid options.</p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Partial Upfront Payment Rule</label>
                                <select name="shipping_rules[cod][upfront_type]" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900" onchange="toggleUpfrontFields(this.value)">
                                    <option value="none" {{ ($settings['shipping_rules']['cod']['upfront_type'] ?? 'none') === 'none' ? 'selected' : '' }}>None (Full amount on delivery)</option>
                                    <option value="fee_only" {{ ($settings['shipping_rules']['cod']['upfront_type'] ?? '') === 'fee_only' ? 'selected' : '' }}>Pay COD Shipping Fee Upfront</option>
                                    <option value="tiered" {{ ($settings['shipping_rules']['cod']['upfront_type'] ?? '') === 'tiered' ? 'selected' : '' }}>Pay Tiered Amount Upfront (Based on Order Total)</option>
                                </select>
                            </div>

                            <div class="tiered-upfront-fields bg-gray-50/70 border border-gray-100 p-4 rounded-xl space-y-3" style="display: {{ ($settings['shipping_rules']['cod']['upfront_type'] ?? '') === 'tiered' ? 'block' : 'none' }}">
                                <div class="flex items-center justify-between">
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Upfront Tiers (Up to Order Value → Upfront {{ $currencySymbol }})</label>
                                    <button type="button" onclick="addUpfrontTierRow()" class="px-2.5 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">+ Add Tier</button>
                                </div>
                                <div id="cod-upfront-tiers-container" class="space-y-2">
                                    @php $upfrontTiers = $settings['shipping_rules']['cod']['upfront_tiers'] ?? []; @endphp
                                    @if(empty($upfrontTiers))
                                        <div class="flex items-center gap-2.5 upfront-tier-row">
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][upfront_tiers][0][up_to]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 1000">
                                            </div>
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Upfront {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][upfront_tiers][0][fee]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 300">
                                            </div>
                                            <button type="button" onclick="this.closest('.upfront-tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                        </div>
                                    @else
                                        @foreach($upfrontTiers as $i => $tier)
                                        <div class="flex items-center gap-2.5 upfront-tier-row">
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][upfront_tiers][{{$i}}][up_to]" value="{{ $tier['up_to'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 1000">
                                            </div>
                                            <div class="flex items-center gap-2 flex-1">
                                                <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Upfront {{ $currencySymbol }}</span>
                                                <input type="number" name="shipping_rules[cod][upfront_tiers][{{$i}}][fee]" value="{{ $tier['fee'] ?? '' }}" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 300">
                                            </div>
                                            <button type="button" onclick="this.closest('.upfront-tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
                                        </div>
                                        @endforeach
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-400">Example: "Up to 1000" → "Upfront 300", then "Up to 5000" → "Upfront 500".</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Description / Notes</label>
                            <textarea name="shipping_rules[cod][notes]" rows="2" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="e.g. Additional fee for COD orders.">{{ $settings['shipping_rules']['cod']['notes'] ?? '' }}</textarea>
                        </div>

                        <div class="border-t border-gray-100 pt-4 space-y-4">
                            <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-4 flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">COD Upfront Amount Refundable</p>
                                    <p class="text-[11px] text-gray-500 mt-0.5">If disabled, upfront COD charges are forfeited upon order cancellation.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="hidden" name="shipping_rules[cod][upfront_refundable]" value="0">
                                    <input type="checkbox" name="shipping_rules[cod][upfront_refundable]" value="1" {{ ($settings['shipping_rules']['cod']['upfront_refundable'] ?? '0') == '1' ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                </label>
                            </div>

                            <div>
                                <h4 class="text-sm font-bold text-gray-900">Order Action Fees (%)</h4>
                                <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">Return & exchange fees are calculated as a percentage of the base Order Value (excluding COD fees).</p>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Cancel (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[cod][cancel_fee]" value="{{ $settings['shipping_rules']['cod']['cancel_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Return (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[cod][return_fee]" value="{{ $settings['shipping_rules']['cod']['return_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">Exchange (%)</label>
                                    <input type="number" step="0.01" name="shipping_rules[cod][exchange_fee]" value="{{ $settings['shipping_rules']['cod']['exchange_fee'] ?? '0' }}" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom Save Bar --}}
        <div class="flex justify-end pt-2">
            <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                Save Configuration
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    const CURRENCY_SYMBOL = @json($currencySymbol);

    function switchTab(tab) {
        localStorage.setItem('activeTaxShippingTab', tab);

        document.getElementById('tab-content-tax').classList.toggle('hidden', tab !== 'tax');
        document.getElementById('tab-content-shipping').classList.toggle('hidden', tab !== 'shipping');

        const taxBtn = document.getElementById('tab-btn-tax');
        const shipBtn = document.getElementById('tab-btn-shipping');

        taxBtn.className = tab === 'tax'
            ? 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-gray-900 text-white border-gray-900 shadow-sm'
            : 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-white text-gray-600 border-gray-200 hover:bg-gray-50';
        taxBtn.querySelector('span').className = `w-2 h-2 rounded-full ${tab === 'tax' ? 'bg-white' : 'bg-emerald-500'}`;

        shipBtn.className = tab === 'shipping'
            ? 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-gray-900 text-white border-gray-900 shadow-sm'
            : 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border bg-white text-gray-600 border-gray-200 hover:bg-gray-50';
        shipBtn.querySelector('span').className = `w-2 h-2 rounded-full ${tab === 'shipping' ? 'bg-white' : 'bg-indigo-500'}`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const activeTab = localStorage.getItem('activeTaxShippingTab') || 'tax';
        switchTab(activeTab);
    });

    function toggleTaxSettings(enabled) {
        document.getElementById('tax-settings-container').style.display = enabled ? 'block' : 'none';
    }

    let taxIndex = {{ count($settings['taxes'] ?? []) }};
    function addTaxRow() {
        const id = 't_' + Math.random().toString(36).substring(7);
        const html = `
            <div class="flex items-end gap-3 bg-gray-50/70 border border-gray-100 rounded-xl p-3.5 tax-row" data-id="${id}">
                <input type="hidden" name="taxes[${taxIndex}][id]" value="${id}">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Tax Name</label>
                    <input type="text" name="taxes[${taxIndex}][name]" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="e.g. GST 5%">
                </div>
                <div class="w-36">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Rate (%)</label>
                    <input type="number" step="0.01" name="taxes[${taxIndex}][rate]" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="5.0">
                </div>
                <button type="button" onclick="this.closest('.tax-row').remove()" class="px-3 py-2 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">
                    Remove
                </button>
            </div>
        `;
        document.getElementById('tax-container').insertAdjacentHTML('beforeend', html);
        taxIndex++;
    }

    function toggleShippingFields(method, value) {
        const flatFields = document.querySelector('.flat-fields-' + method);
        const tieredFields = document.querySelector('.tiered-fields-' + method);

        if (value === 'free' || value === 'included') {
            flatFields.style.display = 'none';
            tieredFields.style.display = 'none';
        } else if (value === 'flat') {
            flatFields.style.display = 'block';
            tieredFields.style.display = 'none';
        } else if (value === 'tiered') {
            flatFields.style.display = 'none';
            tieredFields.style.display = 'block';
        }
    }

    let tierIndex = 999;
    function addTierRow(method) {
        const container = document.getElementById(method + '-tiers-container');
        const html = `
            <div class="flex items-center gap-2.5 tier-row">
                <div class="flex items-center gap-2 flex-1">
                    <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to ${CURRENCY_SYMBOL}</span>
                    <input type="number" name="shipping_rules[${method}][tiers][${tierIndex}][up_to]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 599">
                </div>
                <div class="flex items-center gap-2 flex-1">
                    <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Fee ${CURRENCY_SYMBOL}</span>
                    <input type="number" name="shipping_rules[${method}][tiers][${tierIndex}][fee]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 80">
                </div>
                <button type="button" onclick="this.closest('.tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        tierIndex++;
    }

    function toggleUpfrontFields(value) {
        const tieredFields = document.querySelector('.tiered-upfront-fields');
        tieredFields.style.display = value === 'tiered' ? 'block' : 'none';
    }

    let upfrontTierIndex = 999;
    function addUpfrontTierRow() {
        const container = document.getElementById('cod-upfront-tiers-container');
        const html = `
            <div class="flex items-center gap-2.5 upfront-tier-row">
                <div class="flex items-center gap-2 flex-1">
                    <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Up to ${CURRENCY_SYMBOL}</span>
                    <input type="number" name="shipping_rules[cod][upfront_tiers][${upfrontTierIndex}][up_to]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 1000">
                </div>
                <div class="flex items-center gap-2 flex-1">
                    <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">Upfront ${CURRENCY_SYMBOL}</span>
                    <input type="number" name="shipping_rules[cod][upfront_tiers][${upfrontTierIndex}][fee]" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-sm" placeholder="e.g. 300">
                </div>
                <button type="button" onclick="this.closest('.upfront-tier-row').remove()" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">✕</button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        upfrontTierIndex++;
    }
</script>
@endpush
@endsection
