@extends('layouts.admin')

@section('header', 'General Settings')

@section('content')
<form action="{{ route('admin.online-store.general-settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="w-full space-y-6 pb-24">
        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">General Settings</h1>
                <p class="text-sm text-gray-500 mt-0.5">Manage store identity, currency, timezone, typography, and social links.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    Save Settings
                </button>
            </div>
        </div>
        {{-- ── STORE INFORMATION ─────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Store Information</h3>
            <p class="text-sm text-gray-500 mb-6">Basic details about your online store.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Store Name</label>
                    <input type="text" name="store_name" value="{{ $settings['store_name'] }}"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Legal Business Name</label>
                    <input type="text" name="business_name" value="{{ $settings['business_name'] ?? '' }}"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tax ID / GST Number</label>
                    <input type="text" name="tax_id" id="general_tax_id_input" value="{{ $settings['tax_id'] ?? '' }}"
                        placeholder="e.g. 29AAAAA0000A1Z5"
                        oninput="autoDetectGstState(this.value, 'general_gst_state_select')"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent uppercase focus:outline-none focus:ring-1 focus:ring-black">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Registered Business State (for GST)</label>
                    @php
                        $stateList = $indianStates ?? [
                            'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar',
                            'Chandigarh', 'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa',
                            'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka',
                            'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya',
                            'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim',
                            'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'
                        ];
                        $selectedGstState = $settings['gst_registered_state'] ?? '';
                    @endphp
                    <select name="gst_registered_state" id="general_gst_state_select"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <option value="">— Select Registered GST State —</option>
                        @foreach($stateList as $stateOption)
                            <option value="{{ $stateOption }}" {{ strcasecmp($selectedGstState, $stateOption) === 0 ? 'selected' : '' }}>
                                {{ $stateOption }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Used to determine Intra-state (CGST+SGST) vs Inter-state (IGST) on online orders.</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Store Description (SEO/Footer)</label>
                    <textarea name="store_description" rows="2"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">{{ $settings['store_description'] ?? '' }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Store Address</label>
                    <textarea name="store_address" rows="3"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">{{ $settings['store_address'] }}</textarea>
                </div>
            </div>
            <script>
                function autoDetectGstState(gstin, selectId) {
                    const map = {
                        '01':'Jammu and Kashmir','02':'Himachal Pradesh','03':'Punjab','04':'Chandigarh',
                        '05':'Uttarakhand','06':'Haryana','07':'Delhi','08':'Rajasthan','09':'Uttar Pradesh',
                        '10':'Bihar','11':'Sikkim','12':'Arunachal Pradesh','13':'Nagaland','14':'Manipur',
                        '15':'Mizoram','16':'Tripura','17':'Meghalaya','18':'Assam','19':'West Bengal',
                        '20':'Jharkhand','21':'Odisha','22':'Chhattisgarh','23':'Madhya Pradesh','24':'Gujarat',
                        '26':'Dadra and Nagar Haveli and Daman and Diu','27':'Maharashtra','28':'Andhra Pradesh',
                        '29':'Karnataka','30':'Goa','31':'Lakshadweep','32':'Kerala','33':'Tamil Nadu',
                        '34':'Puducherry','35':'Andaman and Nicobar Islands','36':'Telangana','37':'Andhra Pradesh','38':'Ladakh'
                    };
                    const clean = (gstin || '').trim();
                    if (clean.length >= 2) {
                        const code = clean.substring(0, 2);
                        const el = document.getElementById(selectId);
                        if (map[code] && el) {
                            el.value = map[code];
                        }
                    }
                }
            </script>
        </div>

        {{-- ── CUSTOMER SUPPORT & CONTACTS ───────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Customer Support</h3>
            <p class="text-sm text-gray-500 mb-6">Contact channels displayed to your customers.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Support Email</label>
                    <input type="email" name="support_email" value="{{ $settings['support_email'] ?? '' }}"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Support Phone</label>
                    <input type="text" name="support_phone" value="{{ $settings['support_phone'] }}"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] ?? '' }}"
                        placeholder="e.g. +91 9876543210"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Support Hours</label>
                    <input type="text" name="customer_support_hours" value="{{ $settings['customer_support_hours'] ?? '' }}"
                        placeholder="e.g. Mon-Fri 9AM - 6PM"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
            </div>
        </div>

        {{-- ── SOCIAL MEDIA LINKS ────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Social Media Links</h3>
            <p class="text-sm text-gray-500 mb-6">Connect your social accounts to display icons in the footer.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Instagram URL</label>
                    <input type="url" name="social_instagram" value="{{ $settings['social_instagram'] ?? '' }}"
                        placeholder="https://instagram.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Facebook URL</label>
                    <input type="url" name="social_facebook" value="{{ $settings['social_facebook'] ?? '' }}"
                        placeholder="https://facebook.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Twitter (X) URL</label>
                    <input type="url" name="social_twitter" value="{{ $settings['social_twitter'] ?? '' }}"
                        placeholder="https://twitter.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">YouTube URL</label>
                    <input type="url" name="social_youtube" value="{{ $settings['social_youtube'] ?? '' }}"
                        placeholder="https://youtube.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">TikTok URL</label>
                    <input type="url" name="social_tiktok" value="{{ $settings['social_tiktok'] ?? '' }}"
                        placeholder="https://tiktok.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pinterest URL</label>
                    <input type="url" name="social_pinterest" value="{{ $settings['social_pinterest'] ?? '' }}"
                        placeholder="https://pinterest.com/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp URL</label>
                    <input type="url" name="social_whatsapp" value="{{ $settings['social_whatsapp'] ?? '' }}"
                        placeholder="https://wa.me/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">LinkedIn URL</label>
                    <input type="url" name="social_linkedin" value="{{ $settings['social_linkedin'] ?? '' }}"
                        placeholder="https://linkedin.com/in/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Arattai URL</label>
                    <input type="url" name="social_arattai" value="{{ $settings['social_arattai'] ?? '' }}"
                        placeholder="https://arattai.in/..."
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
            </div>

            <div class="mt-8 border-t border-gray-100 pt-6" x-data="customSocialLinks()">
                <h4 class="text-md font-semibold text-gray-800 mb-4 flex items-center justify-between">
                    <span>Custom Social Links</span>
                    <button type="button" @click="addLink" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-black">
                        + Add Custom Link
                    </button>
                </h4>
                <input type="hidden" name="social_custom_links" :value="JSON.stringify(links)">
                
                <div class="space-y-3">
                    <template x-for="(link, index) in links" :key="index">
                        <div class="flex items-start gap-3 p-3 border border-gray-200 rounded-lg bg-gray-50">
                            <div class="flex-1">
                                <input type="text" x-model="link.label" placeholder="Platform Name (e.g. LinkedIn)" class="w-full border border-gray-300 rounded px-2 py-1.5 text-xs mb-2">
                                <input type="url" x-model="link.url" placeholder="https://..." class="w-full border border-gray-300 rounded px-2 py-1.5 text-xs">
                            </div>
                            <button type="button" @click="removeLink(index)" class="text-gray-400 hover:text-red-500 pt-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </template>
                    <div x-show="links.length === 0" class="text-sm text-gray-500 italic py-2">
                        No custom links added.
                    </div>
                </div>
            </div>
        </div>

        {{-- ── COOKIE WIDGET ─────────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Cookie Consent Widget</h3>
            <p class="text-sm text-gray-500 mb-6">Manage the DPDP-compliant cookie widget.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Widget Position</label>
                    <select name="cookie_widget_position" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <option value="left" {{ ($settings['cookie_widget_position'] ?? 'left') === 'left' ? 'selected' : '' }}>Bottom Left</option>
                        <option value="right" {{ ($settings['cookie_widget_position'] ?? 'left') === 'right' ? 'selected' : '' }}>Bottom Right</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Theme Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" name="cookie_widget_color" value="{{ $settings['cookie_widget_color'] ?? '#000000' }}"
                            class="h-9 w-12 border border-gray-300 rounded cursor-pointer">
                        <input type="text" value="{{ $settings['cookie_widget_color'] ?? '#000000' }}"
                            class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                            oninput="this.previousElementSibling.value = this.value">
                    </div>
                </div>
            </div>
        </div>

        {{-- ── LOCALIZATION ──────────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Localization</h3>
            <p class="text-sm text-gray-500 mb-6">Set your store's default currency and time preferences.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Default Currency</label>
                    <select name="default_currency"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        @foreach($currencies as $code => $name)
                            <option value="{{ $code }}" {{ $settings['default_currency'] == $code ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency Symbol</label>
                    <input type="text" name="currency_symbol" value="{{ $settings['currency_symbol'] }}"
                        placeholder="e.g. ₹, $"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Time Zone</label>
                    <select name="time_zone"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        @foreach($timezones as $tz)
                            <option value="{{ $tz['id'] }}" {{ $settings['time_zone'] == $tz['id'] ? 'selected' : '' }}>
                                {{ $tz['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date Format</label>
                    <select name="date_format"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <option value="d/m/Y" {{ $settings['date_format'] == 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY (e.g. 28/03/2026)</option>
                        <option value="m/d/Y" {{ $settings['date_format'] == 'm/d/Y' ? 'selected' : '' }}>MM/DD/YYYY (e.g. 03/28/2026)</option>
                        <option value="Y-m-d" {{ $settings['date_format'] == 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD (e.g. 2026-03-28)</option>
                        <option value="M j, Y" {{ $settings['date_format'] == 'M j, Y' ? 'selected' : '' }}>Month DD, YYYY (e.g. Mar 28, 2026)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ── STANDARDS & UNITS ─────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Standards & Format</h3>
            <p class="text-sm text-gray-500 mb-6">Define the measurement systems for your products.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Weight Unit</label>
                    <select name="weight_unit"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <option value="kg" {{ $settings['weight_unit'] == 'kg' ? 'selected' : '' }}>Kilograms (kg)</option>
                        <option value="g" {{ $settings['weight_unit'] == 'g' ? 'selected' : '' }}>Grams (g)</option>
                        <option value="lb" {{ $settings['weight_unit'] == 'lb' ? 'selected' : '' }}>Pounds (lb)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Length Unit</label>
                    <select name="length_unit"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <option value="cm" {{ $settings['length_unit'] == 'cm' ? 'selected' : '' }}>Centimeters (cm)</option>
                        <option value="m" {{ $settings['length_unit'] == 'm' ? 'selected' : '' }}>Meters (m)</option>
                        <option value="in" {{ $settings['length_unit'] == 'in' ? 'selected' : '' }}>Inches (in)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ── BRAND ASSETS (LOGOS) ──────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Brand Assets</h3>
            <p class="text-sm text-gray-500 mb-6">Upload your store's main logo and favicon.</p>

            <div class="space-y-6">
                <!-- Main Logo -->
                <div class="flex items-center gap-6 p-4 bg-gray-50 rounded-lg">
                    <div class="w-24 h-24 bg-white border rounded flex items-center justify-center overflow-hidden" id="preview-container-main_logo">
                        @if($logo = ($themeSettings->get('logos', collect())->where('key', 'main_logo')->first() ?? null))
                            <img src="{{ asset($logo->value) }}" class="max-w-full max-h-full object-contain" id="img-main_logo">
                        @else
                            <div class="flex flex-col items-center gap-1">
                                <span class="text-[10px] text-gray-400 font-bold uppercase">No Logo</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Main Logo</label>
                        <input type="file" name="logos[main_logo]" onchange="previewImage(this, 'main_logo')" class="text-sm file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:font-medium file:bg-gray-100 hover:file:bg-gray-200">
                    </div>
                </div>

                <!-- Favicon -->
                <div class="flex items-center gap-6 p-4 bg-gray-50 rounded-lg">
                    <div class="w-12 h-12 bg-white border rounded flex items-center justify-center overflow-hidden" id="preview-container-favicon">
                        @if($favicon = ($themeSettings->get('logos', collect())->where('key', 'favicon')->first() ?? null))
                            <img src="{{ asset($favicon->value) }}" class="max-w-full max-h-full object-contain" id="img-favicon">
                        @else
                            <span class="text-[10px] text-gray-400 font-bold uppercase">Fav</span>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Favicon</label>
                        <input type="file" name="logos[favicon]" onchange="previewImage(this, 'favicon')" class="text-sm file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:font-medium file:bg-gray-100 hover:file:bg-gray-200">
                    </div>
                </div>
            </div>
        </div>

        {{-- ── VISUAL IDENTITY (COLORS) ──────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Visual Identity: Colors</h3>
            <p class="text-sm text-gray-500 mb-6">Set your primary, secondary, and accent colors.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @php
                    $primary = $themeSettings->get('colors', collect())->where('key', 'primary_color')->first()->value ?? '#000000';
                    $secondary = $themeSettings->get('colors', collect())->where('key', 'secondary_color')->first()->value ?? '#ffffff';
                    $accent = $themeSettings->get('colors', collect())->where('key', 'accent_color')->first()->value ?? '#3b82f6';
                @endphp
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Primary Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" name="primary_color" value="{{ $primary }}" class="h-10 w-10 border border-gray-300 rounded cursor-pointer">
                        <input type="text" value="{{ $primary }}" class="flex-1 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent font-mono uppercase bg-gray-50" readonly>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" name="secondary_color" value="{{ $secondary }}" class="h-10 w-10 border border-gray-300 rounded cursor-pointer">
                        <input type="text" value="{{ $secondary }}" class="flex-1 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent font-mono uppercase bg-gray-50" readonly>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Accent Color</label>
                    <div class="flex items-center gap-2">
                        <input type="color" name="accent_color" value="{{ $accent }}" class="h-10 w-10 border border-gray-300 rounded cursor-pointer">
                        <input type="text" value="{{ $accent }}" class="flex-1 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent font-mono uppercase bg-gray-50" readonly>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── TYPOGRAPHY ────────────────────────────────── --}}
        @php
            $typographySettings = $themeSettings->get('typography', collect());
            $headingFontFile = $typographySettings->where('key', 'heading_font_file')->first()->value ?? '';
            $bodyFontFile = $typographySettings->where('key', 'body_font_file')->first()->value ?? '';
        @endphp
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Typography</h3>
            <p class="text-sm text-gray-500 mb-6">Choose Google Fonts or upload self-hosted <code class="text-xs bg-gray-100 px-1 py-0.5 rounded">.woff2</code> / <code class="text-xs bg-gray-100 px-1 py-0.5 rounded">.woff</code> files for zero external font requests.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Heading Font</label>
                    <select name="heading_font" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        @foreach($googleFonts as $font)
                            <option value="{{ $font }}" {{ ($typographySettings->where('key', 'heading_font')->first()->value ?? 'Inter') == $font ? 'selected' : '' }}>{{ $font }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Body Font</label>
                    <select name="body_font" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        @foreach($googleFonts as $font)
                            <option value="{{ $font }}" {{ ($typographySettings->where('key', 'body_font')->first()->value ?? 'Open Sans') == $font ? 'selected' : '' }}>{{ $font }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Self-Hosted Heading Font (.woff2 / .woff)</label>
                    <input type="file" name="heading_font_file" accept=".woff2,.woff" class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                    <p class="text-xs text-gray-500 mt-1">Recommended: <code>.woff2</code> (max 2 MB). Overrides Google Fonts for headings.</p>
                    @error('heading_font_file')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                    @if($headingFontFile)
                        <div class="mt-2 flex items-center justify-between bg-gray-50 border border-gray-200 rounded px-3 py-1.5 text-xs">
                            <span class="text-gray-700 truncate">Active: <code>{{ basename($headingFontFile) }}</code></span>
                            <label class="inline-flex items-center gap-1.5 text-red-600 cursor-pointer shrink-0 ml-2">
                                <input type="checkbox" name="remove_heading_font_file" value="1" class="rounded border-gray-300">
                                Remove
                            </label>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Self-Hosted Body Font (.woff2 / .woff)</label>
                    <input type="file" name="body_font_file" accept=".woff2,.woff" class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                    <p class="text-xs text-gray-500 mt-1">Recommended: <code>.woff2</code> (max 2 MB). Overrides Google Fonts for body text.</p>
                    @error('body_font_file')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                    @if($bodyFontFile)
                        <div class="mt-2 flex items-center justify-between bg-gray-50 border border-gray-200 rounded px-3 py-1.5 text-xs">
                            <span class="text-gray-700 truncate">Active: <code>{{ basename($bodyFontFile) }}</code></span>
                            <label class="inline-flex items-center gap-1.5 text-red-600 cursor-pointer shrink-0 ml-2">
                                <input type="checkbox" name="remove_body_font_file" value="1" class="rounded border-gray-300">
                                Remove
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── SAVE BAR ──────────────────────────────── --}}
    <div class="bg-gray-50 border-t border-gray-200 p-5 flex justify-end rounded-b-lg">
        <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-md hover:bg-black text-sm font-medium transition-colors">
            Save General Settings
        </button>
    </div>
</form>
@push('scripts')
<script>
    function previewImage(input, type) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const container = document.getElementById(`preview-container-${type}`);
                let img = document.getElementById(`img-${type}`);
                
                if (!img) {
                    container.innerHTML = `<img src="${e.target.result}" class="max-w-full max-h-full object-contain" id="img-${type}">`;
                } else {
                    img.src = e.target.result;
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.addEventListener('alpine:init', () => {
        Alpine.data('customSocialLinks', () => ({
            links: [],
            init() {
                try {
                    let saved = {!! json_encode($settings['social_custom_links'] ?? '[]') !!};
                    if (typeof saved === 'string') {
                        saved = JSON.parse(saved);
                    }
                    this.links = Array.isArray(saved) ? saved : [];
                } catch (e) {
                    this.links = [];
                }
            },
            addLink() {
                this.links.push({ label: '', url: '' });
            },
            removeLink(index) {
                this.links.splice(index, 1);
            }
        }));
    });
</script>
@endpush
@endsection
