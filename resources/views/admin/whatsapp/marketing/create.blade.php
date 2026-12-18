@extends('layouts.admin')
@section('header', 'Create WhatsApp Campaign')

@section('content')
@php
    $templatesJson = $templates->map(function ($t) {
        $components = is_array($t->components) ? $t->components : [];
        $headerComp = collect($components)->firstWhere('type', 'HEADER');
        $bodyComp = collect($components)->firstWhere('type', 'BODY');
        $footerComp = collect($components)->firstWhere('type', 'FOOTER');
        $buttonsComp = collect($components)->firstWhere('type', 'BUTTONS');
        $carouselComp = collect($components)->first(fn ($c) => strtoupper($c['type'] ?? '') === 'CAROUSEL');

        $carouselCards = [];
        if ($carouselComp && ! empty($carouselComp['cards']) && is_array($carouselComp['cards'])) {
            foreach ($carouselComp['cards'] as $cardIdx => $card) {
                $cComps = collect($card['components'] ?? []);
                $cHeader = $cComps->first(fn ($cc) => strtoupper($cc['type'] ?? '') === 'HEADER');
                $cBody = $cComps->first(fn ($cc) => strtoupper($cc['type'] ?? '') === 'BODY');
                $cButtons = $cComps->first(fn ($cc) => strtoupper($cc['type'] ?? '') === 'BUTTONS');

                $carouselCards[] = [
                    'index' => $cardIdx,
                    'header_format' => strtoupper($cHeader['format'] ?? 'NONE'),
                    'body_text' => $cBody['text'] ?? '',
                    'buttons' => $cButtons['buttons'] ?? [],
                ];
            }
        }

        return [
            'id' => $t->id,
            'name' => $t->name,
            'language' => $t->language,
            'category' => $t->category,
            'header_format' => $headerComp['format'] ?? 'NONE',
            'header_text' => $headerComp['text'] ?? '',
            'body_text' => $bodyComp['text'] ?? '',
            'footer_text' => $footerComp['text'] ?? '',
            'buttons' => $buttonsComp['buttons'] ?? [],
            'carousel_cards' => $carouselCards,
            'variables_mapping' => $t->variables_mapping ?? [],
        ];
    })->values();
@endphp

<div class="w-full space-y-6" x-data="campaignBuilder({{ Js::from($templatesJson) }}, {{ Js::from($audienceCounts) }})">

    {{-- Top Bar --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Create WhatsApp Campaign</h1>
            <p class="text-sm text-gray-500">Configure your template, promotional image, action buttons, DPDP audience, and schedule.</p>
        </div>
        <a href="{{ route('admin.online-store.marketing.whatsapp.index') }}" class="text-sm font-bold text-gray-500 hover:text-gray-900">
            &larr; Back to Campaigns
        </a>
    </div>

    @if(session('error'))
    <div class="px-5 py-4 bg-red-50 border border-red-200 text-red-700 text-sm font-bold rounded-2xl">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="px-5 py-4 bg-red-50 border border-red-200 text-red-700 text-sm rounded-2xl">
        <ul class="list-disc list-inside space-y-1 font-medium">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('admin.online-store.marketing.whatsapp.store') }}" method="POST" enctype="multipart/form-data"
          @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Left Column: Form Steps (8 cols) --}}
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">

                {{-- Step 1: Campaign Name & Template --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center">1</span>
                            <h2 class="text-base font-bold text-gray-900">Campaign & Approved Template</h2>
                        </div>
                        <a href="{{ route('admin.whatsapp.templates.create') }}" class="text-xs font-bold text-[#1DA851] hover:underline">
                            + Create New Template on Meta
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Campaign Title <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                placeholder="e.g. Winter Hoodie Launch - 20% Off"
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm font-medium text-gray-900">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Select Meta Approved Template <span class="text-red-500">*</span></label>
                            <select name="template_id" x-model="selectedTemplateId" @change="onTemplateChange()" required
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm font-medium text-gray-900">
                                <option value="">-- Choose an Approved Template --</option>
                                @foreach($templates as $tpl)
                                    <option value="{{ $tpl->id }}">
                                        {{ $tpl->name }} ({{ $tpl->category }} · {{ $tpl->language }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Dynamic Header Image Upload (Only shown if template has IMAGE header) --}}
                    <div x-show="currentTemplate && currentTemplate.header_format === 'IMAGE'" x-cloak class="p-4 bg-emerald-50/50 border border-emerald-200 rounded-xl space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-widest text-emerald-900">Promotional Header Image (Required by Template)</h3>
                                <p class="text-xs text-emerald-700 mt-0.5">Upload a JPG, PNG, or WebP banner. WebP images are automatically converted to JPG for Meta compatibility.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1.5">Upload Image File</label>
                                <input type="file" name="header_image" accept="image/jpeg,image/png,image/webp" @change="previewUpload($event)"
                                    class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-black file:text-white hover:file:bg-gray-800">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1.5">Or Direct Public Image URL</label>
                                <input type="url" name="header_image_url" x-model="headerImageUrl"
                                    placeholder="https://dopestyle.in/storage/..."
                                    class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-lg px-3 py-2 text-xs text-gray-900">
                            </div>
                        </div>
                    </div>

                    {{-- Dynamic Variables & Button Parameters --}}
                    <div x-show="currentTemplate && (headerVars.length > 0 || bodyVars.length > 0 || urlButtonsWithVars.length > 0)" x-cloak class="p-5 bg-gray-50 border border-gray-200 rounded-xl space-y-4">
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-widest text-gray-700">Dynamic Personalization & Button Links</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Use <code class="bg-white px-1.5 py-0.5 rounded border border-gray-200 text-gray-800">{customer_name}</code> to automatically insert each recipient's name, or enter a static promo text / coupon code.
                            </p>
                        </div>

                        {{-- Header Text Variables --}}
                        <template x-for="v in headerVars" :key="'h_' + v.key">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                                <label class="text-xs font-bold text-gray-700" x-text="'Header ' + v.label"></label>
                                <div class="md:col-span-2">
                                    <input type="text" :name="'variables[header][' + v.key + ']'" x-model="variableValues.header[v.key]"
                                        placeholder="e.g. {customer_name}"
                                        class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                </div>
                            </div>
                        </template>

                        {{-- Body Variables --}}
                        <template x-for="v in bodyVars" :key="'b_' + v.key">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                                <label class="text-xs font-bold text-gray-700" x-text="'Body ' + v.label"></label>
                                <div class="md:col-span-2">
                                    <input type="text" :name="'variables[body][' + v.key + ']'" x-model="variableValues.body[v.key]"
                                        placeholder="e.g. {customer_name} or FLAT 25% OFF"
                                        class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                </div>
                            </div>
                        </template>

                        {{-- Dynamic Action Button URL Suffixes --}}
                        <template x-for="btn in urlButtonsWithVars" :key="'btn_' + btn.index">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                                <label class="text-xs font-bold text-gray-700" x-text="'Button (' + btn.text + ') Dynamic Suffix'"></label>
                                <div class="md:col-span-2">
                                    <input type="text" :name="'variables[buttons][' + btn.index + '][1]'" x-model="variableValues.buttons[btn.index]"
                                        placeholder="e.g. collections/new-drop?utm_source=whatsapp"
                                        class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                    <p class="text-[10px] text-gray-400 mt-1" x-text="'Base URL: ' + btn.url"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Carousel Cards Configuration (Only shown if template has CAROUSEL component) --}}
                    <div x-show="carouselCards.length > 0" x-cloak class="p-5 bg-emerald-50/40 border border-emerald-200 rounded-xl space-y-5">
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-widest text-emerald-900">Carousel Cards (<span x-text="carouselCards.length"></span> Cards)</h3>
                            <p class="text-xs text-emerald-700 mt-0.5">Upload an image (or paste a public URL) and fill any card variables or dynamic button links for each card.</p>
                        </div>

                        <div class="space-y-4">
                            <template x-for="(card, cIdx) in carouselCards" :key="'card_' + cIdx">
                                <div class="bg-white border border-emerald-200/80 rounded-xl p-4 space-y-3">
                                    <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                        <span class="text-xs font-black uppercase tracking-wider text-gray-800" x-text="'Card #' + (cIdx + 1)"></span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-gray-100 text-gray-600" x-text="card.header_format"></span>
                                    </div>

                                    <template x-if="card.header_format === 'IMAGE' || card.header_format === 'VIDEO'">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 mb-1" x-text="card.header_format === 'VIDEO' ? 'Video URL' : 'Upload Card Image'"></label>
                                                <template x-if="card.header_format === 'IMAGE'">
                                                    <input type="file" :name="'carousel_images[' + cIdx + ']'" accept="image/jpeg,image/png,image/webp" @change="previewCarouselUpload($event, cIdx)"
                                                        class="w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-black file:text-white hover:file:bg-gray-800">
                                                </template>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 mb-1" x-text="card.header_format === 'VIDEO' ? 'Direct Public Video URL' : 'Or Direct Public Image URL'"></label>
                                                <input type="url" :name="'variables[carousel][' + cIdx + '][header_image_url]'" x-model="variableValues.carousel[cIdx].header_image_url"
                                                    placeholder="https://dopestyle.in/storage/..."
                                                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                            </div>
                                        </div>
                                    </template>

                                    <template x-for="v in card.bodyVars" :key="'cb_' + cIdx + '_' + v.key">
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                                            <label class="text-xs font-bold text-gray-700" x-text="'Card Body ' + v.label"></label>
                                            <div class="md:col-span-2">
                                                <input type="text" :name="'variables[carousel][' + cIdx + '][body][' + v.key + ']'" x-model="variableValues.carousel[cIdx].body[v.key]"
                                                    placeholder="e.g. Oversized Hoodie · ₹1,299"
                                                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                            </div>
                                        </div>
                                    </template>

                                    <template x-for="btn in card.urlButtonsWithVars" :key="'cbtn_' + cIdx + '_' + btn.index">
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                                            <label class="text-xs font-bold text-gray-700" x-text="'Button (' + btn.text + ') Suffix'"></label>
                                            <div class="md:col-span-2">
                                                <input type="text" :name="'variables[carousel][' + cIdx + '][buttons][' + btn.index + '][1]'" x-model="variableValues.carousel[cIdx].buttons[btn.index]"
                                                    placeholder="e.g. products/oversized-hoodie"
                                                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                                <p class="text-[10px] text-gray-400 mt-1" x-text="'Base URL: ' + btn.url"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Step 2: DPDP Consent Audience Selection --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center">2</span>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Target Audience (DPDP Consent Enforced)</h2>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 bg-purple-50 text-purple-700 text-[10px] font-black uppercase tracking-widest rounded-md border border-purple-200">
                            Only WhatsApp Opted-In
                        </span>
                    </div>

                    <p class="text-xs text-gray-500">
                        In compliance with the DPDP Act, promotional campaigns are restricted to customers who consented to <strong>WhatsApp Marketing</strong>. (Transactional messages like Login OTPs & Order updates continue to go to all customers).
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'dpdp_opted_in' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="dpdp_opted_in" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">All DPDP Opted-In Customers</span>
                                    <span class="text-xs font-black text-[#1DA851]">{{ number_format($audienceCounts['dpdp_opted_in']) }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Every registered customer who ticked WhatsApp marketing consent.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'past_buyers' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="past_buyers" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Past Buyers (Opted-In)</span>
                                    <span class="text-xs font-black text-[#1DA851]">{{ number_format($audienceCounts['past_buyers']) }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Opted-in customers who have placed at least 1 order.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'repeat_buyers' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="repeat_buyers" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">VIP / Repeat Buyers (2+ Orders)</span>
                                    <span class="text-xs font-black text-[#1DA851]">{{ number_format($audienceCounts['repeat_buyers']) }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">High-LTV opted-in customers with 2 or more completed orders.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'abandoned_carts' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="abandoned_carts" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Cart Abandoners (Opted-In)</span>
                                    <span class="text-xs font-black text-[#1DA851]">{{ number_format($audienceCounts['abandoned_carts']) }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Opted-in customers with items waiting in their cart.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'no_orders_yet' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="no_orders_yet" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Signed Up — No Orders Yet</span>
                                    <span class="text-xs font-black text-[#1DA851]">{{ number_format($audienceCounts['no_orders_yet']) }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Great for first-purchase welcome offers & coupon codes.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="audienceType === 'custom_numbers' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="audience_type" value="custom_numbers" x-model="audienceType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Custom Phone List</span>
                                    <span class="text-[10px] font-bold text-gray-400">Manual</span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Paste specific phone numbers (one per line or comma-separated).</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="audienceType === 'custom_numbers'" x-cloak class="pt-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Enter Phone Numbers (Format: <code class="bg-gray-100 px-1 rounded">9876543210</code> or <code class="bg-gray-100 px-1 rounded">Karan: 9876543210</code>)</label>
                        <textarea name="custom_numbers" rows="4"
                            placeholder="Karan: 9876543210&#10;919812345678"
                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-xs font-mono text-gray-900">{{ old('custom_numbers') }}</textarea>
                    </div>

                    {{-- Collapsible Preview of DPDP Opted-In Customers --}}
                    <div x-data="{ showList: false }" class="border-t border-gray-100 pt-3">
                        <button type="button" @click="showList = !showList" class="text-xs font-bold text-purple-700 hover:text-purple-900 flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            <span x-text="showList ? 'Hide DPDP Opted-In Customer Records' : 'View DPDP Opted-In Customer Records ({{ $optedInCustomers->count() }})'"></span>
                        </button>

                        <div x-show="showList" x-cloak class="mt-3 max-h-56 overflow-y-auto border border-gray-200 rounded-xl">
                            <table class="w-full text-left text-xs text-gray-600">
                                <thead class="bg-gray-50 text-[10px] font-black uppercase text-gray-400 sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2">Customer</th>
                                        <th class="px-3 py-2">Phone</th>
                                        <th class="px-3 py-2">Consent Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($optedInCustomers as $c)
                                        <tr>
                                            <td class="px-3 py-2 font-semibold text-gray-800">{{ $c->name }}</td>
                                            <td class="px-3 py-2 font-mono">{{ $c->phone }}</td>
                                            <td class="px-3 py-2 text-gray-400">
                                                {{ $c->marketing_consent_timestamp ? $c->marketing_consent_timestamp->format('M d, Y H:i') : 'Opted-In' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3 py-4 text-center text-gray-400">No opted-in customers found yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Step 3: Schedule or Send Immediately --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-5">
                    <div class="flex items-center gap-2.5 border-b border-gray-100 pb-4">
                        <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center">3</span>
                        <h2 class="text-base font-bold text-gray-900">Delivery Schedule (Cron Powered)</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="scheduleType === 'now' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="schedule_type" value="now" x-model="scheduleType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div>
                                <div class="text-xs font-bold text-gray-900">Send Immediately</div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Starts sending right away in rate-limited batches.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="scheduleType === 'scheduled' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="schedule_type" value="scheduled" x-model="scheduleType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div>
                                <div class="text-xs font-bold text-gray-900">Schedule for Later</div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Pick a date & time; the server cron job will trigger it automatically.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            :class="scheduleType === 'draft' ? 'border-[#25D366] bg-[#25D366]/5' : 'border-gray-200 hover:bg-gray-50'">
                            <input type="radio" name="schedule_type" value="draft" x-model="scheduleType" class="mt-0.5 text-[#25D366] focus:ring-[#25D366]">
                            <div>
                                <div class="text-xs font-bold text-gray-900">Save as Draft</div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Save configuration without dispatching yet.</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="scheduleType === 'scheduled'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Launch Date & Time (IST)</label>
                            <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', now()->addHour()->format('Y-m-d\TH:i')) }}"
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-2.5 text-sm font-medium text-gray-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Internal Notes (Optional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Sent for Diwali weekend promo"
                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-xl px-4 py-2.5 text-xs text-gray-900">
                    </div>

                    <div class="pt-2 flex items-center gap-3">
                        <button type="submit" :disabled="submitting"
                                class="inline-flex items-center gap-2 px-7 py-3 bg-[#25D366] hover:bg-[#1DA851] text-white text-sm font-bold rounded-xl transition-all shadow-sm shadow-[#25D366]/30 disabled:opacity-70 disabled:cursor-not-allowed">
                            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <template x-if="!submitting">
                                <span>
                                    <span x-show="scheduleType === 'now'">Launch Campaign Now</span>
                                    <span x-show="scheduleType === 'scheduled'" x-cloak>Schedule Campaign</span>
                                    <span x-show="scheduleType === 'draft'" x-cloak>Save Campaign Draft</span>
                                </span>
                            </template>
                            <template x-if="submitting">
                                <span>
                                    <span x-show="scheduleType === 'now'">Launching Campaign...</span>
                                    <span x-show="scheduleType === 'scheduled'" x-cloak>Scheduling Campaign...</span>
                                    <span x-show="scheduleType === 'draft'" x-cloak>Saving Draft...</span>
                                </span>
                            </template>
                        </button>
                        <a href="{{ route('admin.online-store.marketing.whatsapp.index') }}"
                           :class="{ 'pointer-events-none opacity-50': submitting }"
                           class="px-5 py-3 border border-gray-200 text-gray-600 text-sm font-bold rounded-xl hover:bg-gray-50">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>

            {{-- Right Column: Live WhatsApp Preview & Test Send (4 cols) --}}
            <div class="lg:col-span-5 xl:col-span-4 space-y-6 lg:sticky lg:top-6">

                {{-- WhatsApp Mobile Preview Card --}}
                <div class="bg-[#EFEAE2] rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="bg-[#075E54] text-white px-4 py-3 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs">DS</div>
                        <div>
                            <div class="text-xs font-bold flex items-center gap-1">
                                Dope Style
                                <svg class="w-3.5 h-3.5 text-[#25D366]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            </div>
                            <div class="text-[10px] text-white/75">Official Business Account</div>
                        </div>
                    </div>

                    <div class="p-4 min-h-[260px] flex flex-col justify-center">
                        <template x-if="!currentTemplate">
                            <div class="text-center py-12 text-xs text-gray-500">
                                Select a template on the left to preview the message, image banner, and action buttons.
                            </div>
                        </template>

                        <template x-if="currentTemplate">
                            <div class="bg-white rounded-2xl rounded-tl-sm shadow-sm overflow-hidden max-w-[92%]">
                                {{-- Image Header Preview --}}
                                <template x-if="currentTemplate.header_format === 'IMAGE'">
                                    <div class="w-full h-40 bg-gray-100 flex items-center justify-center overflow-hidden border-b border-gray-100">
                                        <template x-if="previewImageSrc">
                                            <img :src="previewImageSrc" class="w-full h-full object-cover" alt="Header Preview">
                                        </template>
                                        <template x-if="!previewImageSrc">
                                            <div class="text-center text-gray-400 text-xs p-4">
                                                <svg class="w-8 h-8 mx-auto mb-1 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                Promotional Image Banner
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Text Body --}}
                                <div class="p-3.5 space-y-1.5">
                                    <template x-if="currentTemplate.header_format === 'TEXT' && currentTemplate.header_text">
                                        <div class="font-bold text-xs text-gray-900" x-text="renderPreviewText(currentTemplate.header_text, 'header')"></div>
                                    </template>

                                    <div class="text-xs text-gray-800 whitespace-pre-line leading-relaxed" x-text="renderPreviewText(currentTemplate.body_text, 'body')"></div>

                                    <template x-if="currentTemplate.footer_text">
                                        <div class="text-[10px] text-gray-400 pt-1" x-text="currentTemplate.footer_text"></div>
                                    </template>

                                    <div class="text-[9px] text-gray-400 text-right">12:00 PM</div>
                                </div>

                                {{-- Action Buttons (URL / Call / Quick Reply) --}}
                                <template x-if="currentTemplate.buttons && currentTemplate.buttons.length > 0">
                                    <div class="border-t border-gray-100 divide-y divide-gray-100 bg-gray-50/40">
                                        <template x-for="(btn, bIdx) in currentTemplate.buttons" :key="bIdx">
                                            <div class="py-2.5 px-3 text-center text-xs font-bold text-[#00A5F4] flex items-center justify-center gap-1.5">
                                                <template x-if="btn.type === 'URL'">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                </template>
                                                <template x-if="btn.type === 'PHONE_NUMBER'">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                                </template>
                                                <span x-text="btn.text"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Carousel Cards Horizontal Preview --}}
                                <template x-if="carouselCards.length > 0">
                                    <div class="border-t border-gray-100 p-2.5 bg-[#EFEAE2]/50">
                                        <div class="flex gap-2.5 overflow-x-auto pb-1">
                                            <template x-for="(card, cIdx) in carouselCards" :key="'prev_card_' + cIdx">
                                                <div class="w-48 shrink-0 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                                                    <div class="w-full h-28 bg-gray-100 flex items-center justify-center overflow-hidden border-b border-gray-100">
                                                        <template x-if="carouselCardPreviewSrc(cIdx)">
                                                            <img :src="carouselCardPreviewSrc(cIdx)" class="w-full h-full object-cover" alt="Card Preview">
                                                        </template>
                                                        <template x-if="!carouselCardPreviewSrc(cIdx)">
                                                            <span class="text-[10px] font-bold text-gray-400" x-text="'Card #' + (cIdx + 1) + ' Image'"></span>
                                                        </template>
                                                    </div>
                                                    <div class="p-2.5 text-[11px] text-gray-800 whitespace-pre-line flex-1" x-text="renderCarouselBody(card, cIdx)"></div>
                                                    <template x-if="card.buttons && card.buttons.length > 0">
                                                        <div class="border-t border-gray-100 divide-y divide-gray-100 bg-gray-50/50">
                                                            <template x-for="(btn, bIdx) in card.buttons" :key="'prev_cbtn_' + cIdx + '_' + bIdx">
                                                                <div class="py-1.5 px-2 text-center text-[11px] font-bold text-[#00A5F4] truncate" x-text="btn.text"></div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Send Test Message Box --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Send Test Message First</h3>
                        <p class="text-xs text-gray-500">Verify how your template, image URL, and buttons look on your phone before launching.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3">
                        <input type="text" x-model="testName" placeholder="Test Customer Name (e.g. Karan)"
                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-xl px-3.5 py-2 text-xs text-gray-900">
                        <div class="flex gap-2">
                            <input type="text" x-model="testPhone" placeholder="Phone (e.g. 9876543210)"
                                class="flex-1 bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-xl px-3.5 py-2 text-xs font-mono text-gray-900">
                            <button type="button" @click="sendTestMessage()" :disabled="testLoading || !selectedTemplateId"
                                class="px-4 py-2 bg-black hover:bg-gray-800 disabled:opacity-50 text-white text-xs font-bold rounded-xl shrink-0">
                                <span x-show="!testLoading">Send Test</span>
                                <span x-show="testLoading">Sending...</span>
                            </button>
                        </div>
                    </div>

                    <template x-if="testFeedback">
                        <div class="p-3 rounded-xl text-xs font-semibold"
                            :class="testFeedback.success ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'"
                            x-text="testFeedback.message">
                        </div>
                    </template>
                </div>

            </div>
        </div>
    </form>
</div>

<script>
function campaignBuilder(templates, audienceCounts) {
    return {
        templates: templates || [],
        audienceCounts: audienceCounts || {},
        selectedTemplateId: '{{ old("template_id") }}',
        currentTemplate: null,
        audienceType: '{{ old("audience_type", "dpdp_opted_in") }}',
        scheduleType: '{{ old("schedule_type", "now") }}',
        headerImageUrl: '{{ old("header_image_url") }}',
        uploadedPreviewUrl: '',
        carouselUploadedPreviews: {},
        headerVars: [],
        bodyVars: [],
        urlButtonsWithVars: [],
        carouselCards: [],
        variableValues: {
            header: {},
            body: {},
            buttons: {},
            carousel: {}
        },
        testPhone: '',
        testName: 'Karan',
        testLoading: false,
        submitting: false,
        testFeedback: null,

        init() {
            if (this.selectedTemplateId) {
                this.onTemplateChange();
            }
        },

        get previewImageSrc() {
            return this.uploadedPreviewUrl || this.headerImageUrl || '';
        },

        previewUpload(event) {
            const file = event.target.files[0];
            if (file) {
                this.uploadedPreviewUrl = URL.createObjectURL(file);
            } else {
                this.uploadedPreviewUrl = '';
            }
        },

        previewCarouselUpload(event, cardIdx) {
            const file = event.target.files[0];
            if (file) {
                this.carouselUploadedPreviews = { ...this.carouselUploadedPreviews, [cardIdx]: URL.createObjectURL(file) };
            } else {
                const copy = { ...this.carouselUploadedPreviews };
                delete copy[cardIdx];
                this.carouselUploadedPreviews = copy;
            }
        },

        carouselCardPreviewSrc(cardIdx) {
            return this.carouselUploadedPreviews[cardIdx] || (this.variableValues.carousel[cardIdx] && this.variableValues.carousel[cardIdx].header_image_url) || '';
        },

        onTemplateChange() {
            const id = parseInt(this.selectedTemplateId);
            this.currentTemplate = this.templates.find(t => t.id === id) || null;
            this.headerVars = [];
            this.bodyVars = [];
            this.urlButtonsWithVars = [];
            this.carouselCards = [];
            this.carouselUploadedPreviews = {};
            this.variableValues = { header: {}, body: {}, buttons: {}, carousel: {} };

            if (!this.currentTemplate) return;

            const mapping = this.currentTemplate.variables_mapping || {};

            // Header variables
            if (mapping.header && Array.isArray(mapping.header) && mapping.header.length > 0) {
                mapping.header.forEach((varName, idx) => {
                    this.headerVars.push({ key: varName, label: '@{{' + (idx + 1) + '}} (' + varName + ')' });
                    this.variableValues.header[varName] = varName === 'customer_name' ? '{customer_name}' : '';
                });
            } else if (this.currentTemplate.header_text) {
                const matches = [...this.currentTemplate.header_text.matchAll(/\{\{(\d+)\}\}/g)];
                const nums = [...new Set(matches.map(m => m[1]))];
                nums.forEach(n => {
                    this.headerVars.push({ key: n, label: '@{{' + n + '}}' });
                    this.variableValues.header[n] = n === '1' ? '{customer_name}' : '';
                });
            }

            // Body variables
            if (mapping.body && Array.isArray(mapping.body) && mapping.body.length > 0) {
                mapping.body.forEach((varName, idx) => {
                    this.bodyVars.push({ key: varName, label: '@{{' + (idx + 1) + '}} (' + varName + ')' });
                    this.variableValues.body[varName] = varName === 'customer_name' ? '{customer_name}' : '';
                });
            } else if (this.currentTemplate.body_text) {
                const matches = [...this.currentTemplate.body_text.matchAll(/\{\{(\d+)\}\}/g)];
                const nums = [...new Set(matches.map(m => m[1]))];
                nums.forEach(n => {
                    this.bodyVars.push({ key: n, label: '@{{' + n + '}}' });
                    this.variableValues.body[n] = n === '1' ? '{customer_name}' : '';
                });
            }

            // Dynamic URL buttons
            if (Array.isArray(this.currentTemplate.buttons)) {
                this.currentTemplate.buttons.forEach((btn, idx) => {
                    if (btn.type === 'URL' && btn.url && btn.url.includes('@{{')) {
                        this.urlButtonsWithVars.push({
                            index: idx,
                            text: btn.text,
                            url: btn.url
                        });
                        this.variableValues.buttons[idx] = '';
                    }
                });
            }

            // Carousel cards
            if (Array.isArray(this.currentTemplate.carousel_cards) && this.currentTemplate.carousel_cards.length > 0) {
                this.currentTemplate.carousel_cards.forEach((card, cIdx) => {
                    const cardBodyVars = [];
                    const cardUrlButtons = [];
                    const cardValues = { header_image_url: '', body: {}, buttons: {} };

                    if (card.body_text) {
                        const matches = [...card.body_text.matchAll(/\{\{(\d+)\}\}/g)];
                        const nums = [...new Set(matches.map(m => m[1]))];
                        nums.forEach(n => {
                            cardBodyVars.push({ key: n, label: '@{{' + n + '}}' });
                            cardValues.body[n] = n === '1' ? '{customer_name}' : '';
                        });
                    }

                    if (Array.isArray(card.buttons)) {
                        card.buttons.forEach((btn, bIdx) => {
                            if (btn.type === 'URL' && btn.url && btn.url.includes('@{{')) {
                                cardUrlButtons.push({ index: bIdx, text: btn.text, url: btn.url });
                                cardValues.buttons[bIdx] = '';
                            }
                        });
                    }

                    this.variableValues.carousel[cIdx] = cardValues;
                    this.carouselCards.push({
                        index: cIdx,
                        header_format: card.header_format || 'NONE',
                        body_text: card.body_text || '',
                        buttons: card.buttons || [],
                        bodyVars: cardBodyVars,
                        urlButtonsWithVars: cardUrlButtons,
                    });
                });
            }
        },

        renderCarouselBody(card, cardIdx) {
            if (!card.body_text) return '';
            let out = card.body_text;
            const vals = (this.variableValues.carousel[cardIdx] && this.variableValues.carousel[cardIdx].body) || {};
            (card.bodyVars || []).forEach((v) => {
                const placeholder = '@{{' + v.key + '}}';
                let val = vals[v.key] || placeholder;
                val = val.replace('{customer_name}', this.testName || 'Karan');
                out = out.replaceAll(placeholder, val);
            });
            return out;
        },

        renderPreviewText(text, section) {
            if (!text) return '';
            let out = text;
            const vars = section === 'header' ? this.headerVars : this.bodyVars;
            vars.forEach((v, idx) => {
                const placeholder = '@{{' + (idx + 1) + '}}';
                let val = this.variableValues[section][v.key] || placeholder;
                val = val.replace('{customer_name}', this.testName || 'Karan');
                out = out.replaceAll(placeholder, val);
            });
            return out;
        },

        sendTestMessage() {
            if (!this.testPhone) {
                alert('Please enter a phone number to send the test message.');
                return;
            }
            this.testLoading = true;
            this.testFeedback = null;

            const formEl = this.$el.closest('form');
            const formData = new FormData(formEl);
            formData.set('test_phone', this.testPhone);
            formData.set('test_name', this.testName || 'Test Customer');

            fetch('{{ route("admin.online-store.marketing.whatsapp.send-test") }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                this.testLoading = false;
                this.testFeedback = data;
            })
            .catch(err => {
                this.testLoading = false;
                this.testFeedback = { success: false, message: err.message };
            });
        }
    };
}
</script>
@endsection
