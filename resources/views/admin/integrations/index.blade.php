@extends('layouts.admin')
@section('header', 'Integrations')

@section('content')
@php
    $connectedCount = $integrations->filter(fn ($i) => ($i['status'] === 'active') && ($i['enabled'] ?? false))->count();
    $availableCount = $integrations->filter(fn ($i) => $i['status'] === 'active')->count();
    $soonCount = $integrations->filter(fn ($i) => $i['status'] === 'soon')->count();

    $itemsForJs = $integrations->map(function ($data, $slug) {
        return [
            'slug' => $slug,
            'name' => $data['name'],
            'description' => $data['description'],
            'category' => $data['category'] ?? 'other',
            'status' => $data['status'],
            'enabled' => (bool) ($data['enabled'] ?? false),
        ];
    })->values();
@endphp

<div class="w-full space-y-6" x-data="{
    search: '',
    activeCategory: 'all',
    statusFilter: 'all',
    items: {{ Js::from($itemsForJs) }},
    matches(slug) {
        const item = this.items.find(i => i.slug === slug);
        if (!item) return false;
        if (this.activeCategory !== 'all' && item.category !== this.activeCategory) return false;
        if (this.statusFilter === 'connected' && !(item.status === 'active' && item.enabled)) return false;
        if (this.statusFilter === 'not_configured' && !(item.status === 'active' && !item.enabled)) return false;
        if (this.statusFilter === 'soon' && item.status !== 'soon') return false;
        if (this.search.trim() !== '') {
            const q = this.search.trim().toLowerCase();
            if (!item.name.toLowerCase().includes(q) && !item.description.toLowerCase().includes(q)) return false;
        }
        return true;
    },
    categoryHasVisible(catKey) {
        return this.items.some(i => i.category === catKey && this.matches(i.slug));
    },
    get totalVisible() {
        return this.items.filter(i => this.matches(i.slug)).length;
    },
    resetFilters() {
        this.search = '';
        this.activeCategory = 'all';
        this.statusFilter = 'all';
    }
}">

    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Integrations</h1>
            <p class="text-xs text-gray-500 mt-0.5">Connect payments, shipping, messaging, analytics, and authentication services to your store.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-700">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                {{ $connectedCount }} Connected
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-700">
                {{ $availableCount }} Available
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 border border-gray-200 rounded-xl text-xs font-bold text-gray-500">
                {{ $soonCount }} Coming Soon
            </span>
        </div>
    </div>

    {{-- Search & Filter Toolbar --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-4 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" x-model="search" placeholder="Search integrations (e.g. Razorpay, WhatsApp, Shiprocket, GA4)..."
                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl pl-10 pr-4 py-2.5 text-xs text-gray-900">
            </div>

            <select x-model="statusFilter" aria-label="Filter by status"
                class="md:w-48 bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800">
                <option value="all">All Statuses</option>
                <option value="connected">Connected Only</option>
                <option value="not_configured">Not Configured</option>
                <option value="soon">Coming Soon</option>
            </select>
        </div>

        {{-- Category Pills --}}
        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-gray-100">
            <button type="button" @click="activeCategory = 'all'"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all border"
                :class="activeCategory === 'all' ? 'bg-gray-900 text-white border-black' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'">
                All ({{ $integrations->count() }})
            </button>

            @foreach($categories as $catKey => $catMeta)
                @php
                    $catCount = $integrations->where('category', $catKey)->count();
                @endphp
                <button type="button" @click="activeCategory = '{{ $catKey }}'"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all border"
                    :class="activeCategory === '{{ $catKey }}' ? 'bg-gray-900 text-white border-black' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'">
                    {{ $catMeta['label'] }} ({{ $catCount }})
                </button>
            @endforeach
        </div>
    </div>

    {{-- Categorized Sections --}}
    <div class="space-y-8">
        @foreach($categories as $catKey => $catMeta)
            @php
                $catItems = $integrations->where('category', $catKey);
            @endphp
            <section x-show="categoryHasVisible('{{ $catKey }}')" class="space-y-4">
                <div class="flex items-end justify-between border-b border-gray-200 pb-2.5">
                    <div>
                        <h2 class="text-base font-black text-gray-900 tracking-tight">{{ $catMeta['label'] }}</h2>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $catMeta['description'] }}</p>
                    </div>
                    <span class="text-[11px] font-bold text-gray-400">{{ $catItems->count() }} apps</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($catItems as $slug => $data)
                        @php
                            $isActive = $data['status'] === 'active';
                            $isSoon   = $data['status'] === 'soon';
                            $isEnabled = $data['enabled'] ?? false;
                            $mode      = $data['mode'] ?? 'test';
                        @endphp

                        @if($isActive)
                        <a href="{{ route('admin.online-store.integrations.show', $slug) }}"
                            x-show="matches('{{ $slug }}')"
                            class="group relative bg-white border border-gray-100 rounded-2xl shadow-sm p-5 hover:border-gray-900 hover:shadow-md transition-all duration-200 flex flex-col justify-between">
                        @else
                        <div x-show="matches('{{ $slug }}')"
                            class="group relative bg-white border border-gray-100 rounded-2xl shadow-sm p-5 opacity-65 cursor-not-allowed flex flex-col justify-between">
                        @endif

                            {{-- Status Badge --}}
                            @if($isSoon)
                            <div class="absolute top-4 right-4">
                                <span class="text-[10px] font-black uppercase tracking-widest bg-gray-100 text-gray-500 px-2.5 py-1 rounded-full">Coming Soon</span>
                            </div>
                            @elseif($isActive && $isEnabled)
                                @if(in_array($mode, ['test', 'sandbox']) && in_array($slug, ['razorpay', 'stripe', 'paypal', 'qikink']))
                                <div class="absolute top-4 right-4 flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 rounded-full border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-700">Test Mode</span>
                                </div>
                                @else
                                <div class="absolute top-4 right-4 flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 rounded-full border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Live</span>
                                </div>
                                @endif
                            @endif

                            <div class="flex items-start gap-4 mb-5 pr-20">
                                {{-- Icon --}}
                                @if($slug === 'stripe')
                                <div class="w-12 h-12 rounded-xl bg-[#635BFF] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                    <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M13.976 9.15c-2.172-.806-3.356-1.426-3.356-2.409 0-.831.683-1.305 1.901-1.305 2.227 0 4.515.858 6.09 1.631l.89-5.494C18.252.975 15.697 0 12.165 0 9.667 0 7.589.654 6.104 1.872 4.56 3.147 3.757 4.992 3.757 7.218c0 4.039 2.467 5.76 6.476 7.219 2.585.92 3.445 1.574 3.445 2.583 0 .98-.84 1.545-2.354 1.545-1.875 0-4.965-.921-6.99-2.109l-.9 5.555C5.175 22.99 8.385 24 11.714 24c2.641 0 4.843-.624 6.328-1.813 1.664-1.305 2.525-3.236 2.525-5.732 0-4.128-2.524-5.851-6.591-7.305z"/></svg>
                                </div>
                                @elseif($slug === 'paypal')
                                <div class="w-12 h-12 rounded-xl bg-[#003087] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                    <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106z"/></svg>
                                </div>
                                @elseif($slug === 'razorpay')
                                <div class="w-12 h-12 rounded-xl bg-[#072654] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform p-2">
                                    <img src="https://accounts.razorpay.com/assets/common/logo-icon.svg" alt="Razorpay" class="w-7 h-7 object-contain" />
                                </div>
                                @elseif($slug === 'smtp')
                                <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                                @elseif($slug === 'whatsapp')
                                <div class="w-12 h-12 rounded-xl bg-[#e8faf0] flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#25D366]" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.457L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.825 1.451 5.436 0 9.86-4.37 9.864-9.799.002-2.623-1.023-5.086-2.885-6.948C16.59 2.016 14.1 1.01 11.999 1.01c-5.438 0-9.863 4.372-9.867 9.802-.001 1.73.457 3.41 1.32 4.905l-1.002 3.66 3.755-.985zm12.39-5.421c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'zoho-salesiq')
                                <div class="w-12 h-12 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center shrink-0 p-2">
                                    <img src="{{ asset('images/integrations/zoho-salesiq.png') }}" alt="Zoho SalesIQ" class="w-8 h-8 object-contain" />
                                </div>
                                @elseif($slug === 'google-analytics')
                                <div class="w-12 h-12 rounded-xl bg-orange-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#E37400]" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-5h2v5zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'meta-pixel')
                                <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#0668E1]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'snapchat-pixel')
                                <div class="w-12 h-12 rounded-xl bg-[#FFFC00] flex items-center justify-center shrink-0">
                                    <img src="https://developers.snap.com/img/logo-full.svg" alt="Snapchat" class="w-6 h-6 object-contain" />
                                </div>
                                @elseif($slug === 'gemini')
                                <div class="w-12 h-12 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center shrink-0 p-2">
                                    <img src="{{ asset('images/integrations/Google_Gemini_icon_2025.webp') }}" alt="Google Gemini AI" class="w-8 h-8 object-contain" />
                                </div>
                                @elseif($slug === 'bing-webmaster')
                                <div class="w-12 h-12 rounded-xl bg-teal-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#008373]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'google-search-console')
                                <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'google-merchant')
                                <div class="w-12 h-12 rounded-xl bg-yellow-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'ondc')
                                <div class="w-12 h-12 rounded-xl bg-red-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'social-login')
                                <div class="w-12 h-12 rounded-xl bg-purple-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'twilio')
                                <div class="w-12 h-12 rounded-xl bg-pink-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#F22F46]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'slack')
                                <div class="w-12 h-12 rounded-xl bg-violet-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#4A154B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'shiprocket')
                                <div class="w-12 h-12 rounded-xl bg-[#7367F0]/10 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-[#7367F0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                                    </svg>
                                </div>
                                @elseif($slug === 'algolia')
                                <div class="w-12 h-12 rounded-xl bg-blue-50/70 flex items-center justify-center shrink-0">
                                    <img src="https://media.ffycdn.net/eu/algolia-brand/pGfha1j876LBGBHCHwjj.png?mod=v1/resize=2400" alt="Algolia" class="w-7 h-7 object-contain" />
                                </div>
                                @elseif($slug === 'saasance-push')
                                <div class="w-12 h-12 rounded-xl bg-gray-900 flex items-center justify-center shrink-0">
                                    <img src="https://saasance.com/vyora-admin-icon.png" alt="SaaSance Push Relay" class="w-7 h-7 object-contain" />
                                </div>
                                @elseif($slug === 'zoho-books')
                                <div class="w-12 h-12 rounded-xl bg-gray-50 flex items-center justify-center shrink-0">
                                    <img src="{{ asset('vyora-asset/integration/zoho/zohobooks.webp') }}" alt="Zoho Books" class="w-8 h-8 object-contain" />
                                </div>
                                @else
                                <div class="w-12 h-12 rounded-xl bg-gray-50 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                @endif

                                <div class="min-w-0">
                                    <h3 class="font-bold text-gray-900 text-sm">{{ $data['name'] }}</h3>
                                    <p class="text-xs text-gray-500 mt-1 line-clamp-2 leading-relaxed">{{ $data['description'] }}</p>
                                </div>
                            </div>

                            @if($isActive)
                            <div class="flex items-center justify-between pt-3.5 border-t border-gray-100">
                                <span class="text-xs font-semibold {{ $isEnabled ? 'text-emerald-600' : 'text-gray-400' }}">
                                    {{ $isEnabled ? 'Connected' : 'Not configured' }}
                                </span>
                                <span class="text-xs font-bold text-gray-500 group-hover:text-black transition-colors flex items-center gap-1">
                                    {{ $isEnabled ? 'Manage' : 'Configure' }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>
                            @endif

                        @if($isActive)
                        </a>
                        @else
                        </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Empty State --}}
    <div x-show="totalVisible === 0" x-cloak class="bg-white border border-gray-100 rounded-2xl shadow-sm p-12 text-center space-y-3">
        <p class="text-sm font-bold text-gray-900">No integrations match your search or filters.</p>
        <p class="text-xs text-gray-500">Try clearing your search or switching back to all categories.</p>
        <button type="button" @click="resetFilters()"
            class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-black">
            Reset Filters
        </button>
    </div>

</div>
@endsection
