@extends('layouts.admin')

@section('header', 'Mobile App - UI Customisation & OTA Studio')

@section('content')
<div class="w-full space-y-6 pb-24" x-data="{
    activeTab: (new URLSearchParams(window.location.search).get('tab')) || localStorage.getItem('vyora_mobile_ui_tab') || '{{ $activeTab ?? "theme" }}',
    simScreen: 'home',
    config: {{ json_encode($uiConfig, JSON_UNESCAPED_SLASHES) }},
    storeNavbarMenu: {{ json_encode($storeNavbarMenu, JSON_UNESCAPED_SLASHES) }},
    iconPickerTabIdx: null,
    activeAccordionIdx: 0,

    switchTab(tab, sim = null) {
        this.activeTab = tab;
        if (sim) {
            this.simScreen = sim;
        }
        localStorage.setItem('vyora_mobile_ui_tab', tab);
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    },

    moveHomeSectionUp(idx) {
        if (idx > 0 && this.config.home_sections) {
            const item = this.config.home_sections.splice(idx, 1)[0];
            this.config.home_sections.splice(idx - 1, 0, item);
        }
    },

    moveHomeSectionDown(idx) {
        if (this.config.home_sections && idx < this.config.home_sections.length - 1) {
            const item = this.config.home_sections.splice(idx, 1)[0];
            this.config.home_sections.splice(idx + 1, 0, item);
        }
    },

    init() {
        const urlParams = new URLSearchParams(window.location.search);
        const storedTab = urlParams.get('tab') || localStorage.getItem('vyora_mobile_ui_tab') || '{{ $activeTab ?? "theme" }}';
        if (storedTab && ['theme', 'header', 'explore_menu', 'bottom_nav', 'home_sections'].includes(storedTab)) {
            this.activeTab = storedTab;
            if (storedTab === 'explore_menu') this.simScreen = 'explore';
        }

        if (!this.config.header) {
            this.config.header = {
                logo_alignment: 'left',
                show_search: true,
                search_provider: 'regular',
                search_placeholder: 'Search products, collections...'
            };
        }
        if (!this.config.bottom_nav) {
            this.config.bottom_nav = {
                bg_color: '#FFFFFF',
                border_color: '#EBE8E2',
                active_color: '#0F1115',
                inactive_color: '#9CA3AF',
                tabs: [
                    { id: 'home', label: 'Home', icon: 'home_outlined' },
                    { id: 'explore', label: 'Explore', icon: 'grid_view' },
                    { id: 'bag', label: 'Bag', icon: 'shopping_bag_outlined' },
                    { id: 'account', label: 'Account', icon: 'person_outline' }
                ]
            };
        }
        if (!this.config.bottom_nav.border_color) {
            this.config.bottom_nav.border_color = '#EBE8E2';
        }
        if (!this.config.home_sections) {
            this.config.home_sections = [];
        }
        if (!this.config.explore_menu) {
            this.config.explore_menu = {
                sync_with_store_navbar: true,
                style: 'accordion',
                show_search: true,
                search_placeholder: 'Search all categories & collections...',
                promo_banner: {
                    is_active: false,
                    title: '',
                    subtitle: '',
                    image_url: '',
                    action_type: 'category',
                    action_value: 'all'
                },
                items: this.storeNavbarMenu || []
            };
        }
        if (this.config.explore_menu.sync_with_store_navbar || !this.config.explore_menu.items || this.config.explore_menu.items.length === 0) {
            this.config.explore_menu.items = this.storeNavbarMenu || [];
        }
    },
    availableIcons: [
        { id: 'home_outlined', name: 'Minimal House', category: 'navigation' },
        { id: 'home', name: 'Solid House', category: 'navigation' },
        { id: 'grid_view', name: 'Grid / Catalog', category: 'navigation' },
        { id: 'explore_outlined', name: 'Compass / Explore', category: 'navigation' },
        { id: 'search', name: 'Search Lens', category: 'navigation' },
        { id: 'category_outlined', name: 'Categories Box', category: 'navigation' },
        { id: 'shopping_bag_outlined', name: 'Luxury Bag', category: 'commerce' },
        { id: 'shopping_bag', name: 'Solid Bag', category: 'commerce' },
        { id: 'shopping_cart_outlined', name: 'Shopping Cart', category: 'commerce' },
        { id: 'local_mall_outlined', name: 'Tote Bag', category: 'commerce' },
        { id: 'person_outline', name: 'Minimal User', category: 'user' },
        { id: 'person', name: 'Solid User', category: 'user' },
        { id: 'account_circle_outlined', name: 'User Circle', category: 'user' },
        { id: 'favorite_outline', name: 'Wishlist Heart', category: 'commerce' },
        { id: 'bookmark_outline', name: 'Bookmark Ribbon', category: 'commerce' },
        { id: 'shield_outlined', name: 'VIP Shield', category: 'user' }
    ],
    applyPreset(name) {
        if (name === 'obsidian') {
            this.config.theme.primary_button_bg = '#0F1115';
            this.config.theme.primary_button_text = '#FFFFFF';
            this.config.theme.primary_text = '#14171A';
            this.config.theme.secondary_text = '#78716C';
            this.config.theme.icon_color = '#0F1115';
            this.config.theme.icon_bg_color = '#F3F1EC';
            this.config.theme.app_bg_color = '#FAF9F6';
            this.config.theme.card_bg_color = '#FFFFFF';
            this.config.theme.card_border_color = '#EBE8E2';
            this.config.theme.accent_gold = '#C5A880';
            this.config.bottom_nav.bg_color = '#FFFFFF';
            this.config.bottom_nav.active_color = '#0F1115';
            this.config.bottom_nav.inactive_color = '#9CA3AF';
        } else if (name === 'midnight') {
            this.config.theme.primary_button_bg = '#1E293B';
            this.config.theme.primary_button_text = '#FFFFFF';
            this.config.theme.primary_text = '#0F172A';
            this.config.theme.secondary_text = '#64748B';
            this.config.theme.icon_color = '#1E293B';
            this.config.theme.icon_bg_color = '#F1F5F9';
            this.config.theme.app_bg_color = '#F8FAFC';
            this.config.theme.card_bg_color = '#FFFFFF';
            this.config.theme.card_border_color = '#E2E8F0';
            this.config.theme.accent_gold = '#3B82F6';
            this.config.bottom_nav.bg_color = '#FFFFFF';
            this.config.bottom_nav.active_color = '#1E293B';
            this.config.bottom_nav.inactive_color = '#94A3B8';
        } else if (name === 'cashmere') {
            this.config.theme.primary_button_bg = '#451A03';
            this.config.theme.primary_button_text = '#FFFFFF';
            this.config.theme.primary_text = '#292524';
            this.config.theme.secondary_text = '#78716C';
            this.config.theme.icon_color = '#451A03';
            this.config.theme.icon_bg_color = '#F5F5F4';
            this.config.theme.app_bg_color = '#FFFBEB';
            this.config.theme.card_bg_color = '#FFFFFF';
            this.config.theme.card_border_color = '#FDE68A';
            this.config.theme.accent_gold = '#D97706';
            this.config.bottom_nav.bg_color = '#FFFFFF';
            this.config.bottom_nav.active_color = '#451A03';
            this.config.bottom_nav.inactive_color = '#A8A29E';
        }
    },
    addHeroSlide() {
        if (!this.config.home_sections[0].items) this.config.home_sections[0].items = [];
        this.config.home_sections[0].items.push({
            title: 'NEW COLLECTION 2026',
            subtitle: 'Exclusive luxury arrivals ready to ship',
            image_url: 'https://images.unsplash.com/photo-1469334031218-e382a71b716b?q=80&w=1200',
            button_text: 'DISCOVER MORE',
            action_type: 'category',
            action_value: 'all'
        });
    },
    removeHeroSlide(idx) {
        if (this.config.home_sections[0].items.length > 1) {
            this.config.home_sections[0].items.splice(idx, 1);
        }
    }
}">

    {{-- Top Action Header & OTA Version Tracker --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-black text-gray-900 tracking-tight">App UI Customisation Studio</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-900 text-white">
                    OTA Engine
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Customize colors, navigation icons, and home page banners. Push changes Over-The-Air (OTA) without recompiling or resubmitting the app to App Store or Play Store.
            </p>
        </div>

        <div class="flex items-center space-x-3 flex-shrink-0">
            <div class="text-right hidden sm:block">
                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Published OTA Version</p>
                <p class="text-xs font-mono font-bold text-gray-900">v{{ $uiVersion }} <span class="text-gray-400 font-normal">({{ $lastPublishedAt ? \Carbon\Carbon::parse($lastPublishedAt)->diffForHumans() : 'Never' }})</span></p>
            </div>

            {{-- Save Draft Form --}}
            <form action="{{ route('admin.mobile-app.ui.save') }}" method="POST" class="inline">
                @csrf
                <input type="hidden" name="active_tab" :value="activeTab">
                <input type="hidden" name="ui_config_json" :value="JSON.stringify(config)">
                <button type="submit" class="px-4 py-2.5 bg-white hover:bg-gray-100 border border-gray-300 text-gray-800 text-xs font-bold rounded-xl transition shadow-sm inline-flex items-center">
                    <svg class="w-4 h-4 mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                    Save Draft
                </button>
            </form>

            {{-- Push OTA Update Form --}}
            <form action="{{ route('admin.mobile-app.ui.publish') }}" method="POST" class="inline" onsubmit="return confirm('Publish and push this UI update to all mobile apps via OTA? All mobile users will receive this update on their next app launch without app store update.')">
                @csrf
                <input type="hidden" name="active_tab" :value="activeTab">
                <input type="hidden" name="ui_config_json" :value="JSON.stringify(config)">
                <button type="submit" class="px-5 py-2.5 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition shadow-md hover:shadow-black/20 inline-flex items-center group">
                    <svg class="w-4 h-4 mr-2 text-emerald-400 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                    Publish & Push to Apps (OTA)
                </button>
            </form>
        </div>
    </div>

    {{-- Main Studio Layout: Editor Tabs (Left 60%) + Live Mobile Simulator (Right 40%) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        {{-- ── LEFT: EDITOR TABS (7 COLS) ── --}}
        <div class="lg:col-span-7 space-y-6">
            
            {{-- Tab Switcher --}}
            <div class="bg-white rounded-xl border border-gray-200 p-1.5 grid grid-cols-2 sm:grid-cols-5 gap-1 shadow-sm">
                <button type="button" @click="switchTab('theme', 'home')" :class="activeTab === 'theme' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-600 hover:text-black'" class="py-2 px-2 rounded-lg text-xs font-bold transition text-center truncate">
                    🎨 Colors
                </button>
                <button type="button" @click="switchTab('header', 'home')" :class="activeTab === 'header' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-600 hover:text-black'" class="py-2 px-2 rounded-lg text-xs font-bold transition text-center truncate">
                    🔝 Top Nav
                </button>
                <button type="button" @click="switchTab('explore_menu', 'explore')" :class="activeTab === 'explore_menu' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-600 hover:text-black'" class="py-2 px-2 rounded-lg text-xs font-bold transition text-center truncate">
                    🧭 Explore & Menu
                </button>
                <button type="button" @click="switchTab('bottom_nav')" :class="activeTab === 'bottom_nav' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-600 hover:text-black'" class="py-2 px-2 rounded-lg text-xs font-bold transition text-center truncate">
                    📱 Bottom Nav
                </button>
                <button type="button" @click="switchTab('home_sections', 'home')" :class="activeTab === 'home_sections' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-600 hover:text-black'" class="py-2 px-2 rounded-lg text-xs font-bold transition text-center truncate">
                    🖼️ Home Feed
                </button>
            </div>

            {{-- ── TAB 1: THEME & COLOR PALETTE ── --}}
            <div x-show="activeTab === 'theme'" class="space-y-6">
                
                {{-- Quick Presets --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-gray-900">Curated Luxury Presets</h3>
                        <span class="text-[11px] text-gray-400">One-click color application</span>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <button type="button" @click="applyPreset('obsidian')" class="p-3 rounded-xl border border-gray-200 hover:border-black text-left transition group bg-stone-50/50">
                            <div class="flex space-x-1.5 mb-2">
                                <span class="w-4 h-4 rounded-full bg-[#0F1115] border border-white"></span>
                                <span class="w-4 h-4 rounded-full bg-[#FAF9F6] border border-gray-300"></span>
                                <span class="w-4 h-4 rounded-full bg-[#C5A880] border border-white"></span>
                            </div>
                            <p class="text-xs font-bold text-gray-900 group-hover:text-black">Obsidian Silk</p>
                            <p class="text-[10px] text-gray-500">Classic high luxury</p>
                        </button>

                        <button type="button" @click="applyPreset('midnight')" class="p-3 rounded-xl border border-gray-200 hover:border-black text-left transition group bg-slate-50/50">
                            <div class="flex space-x-1.5 mb-2">
                                <span class="w-4 h-4 rounded-full bg-[#1E293B] border border-white"></span>
                                <span class="w-4 h-4 rounded-full bg-[#F8FAFC] border border-gray-300"></span>
                                <span class="w-4 h-4 rounded-full bg-[#3B82F6] border border-white"></span>
                            </div>
                            <p class="text-xs font-bold text-gray-900 group-hover:text-black">Midnight Slate</p>
                            <p class="text-[10px] text-gray-500">Modern minimalist</p>
                        </button>

                        <button type="button" @click="applyPreset('cashmere')" class="p-3 rounded-xl border border-gray-200 hover:border-black text-left transition group bg-amber-50/30">
                            <div class="flex space-x-1.5 mb-2">
                                <span class="w-4 h-4 rounded-full bg-[#451A03] border border-white"></span>
                                <span class="w-4 h-4 rounded-full bg-[#FFFBEB] border border-gray-300"></span>
                                <span class="w-4 h-4 rounded-full bg-[#D97706] border border-white"></span>
                            </div>
                            <p class="text-xs font-bold text-gray-900 group-hover:text-black">Warm Cashmere</p>
                            <p class="text-[10px] text-gray-500">Earthy couture</p>
                        </button>
                    </div>
                </div>

                {{-- Detailed Color Controls --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-5">
                    <h3 class="text-sm font-black text-gray-900 tracking-tight">Theme & Component Colors</h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Button Background --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Primary Button Background</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.primary_button_bg" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.primary_button_bg" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Button Text --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Primary Button Text</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.primary_button_text" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.primary_button_text" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Primary Text Color --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Headline & Primary Text</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.primary_text" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.primary_text" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Secondary Text Color --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Subtitle & Muted Text</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.secondary_text" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.secondary_text" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Icon Color --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Icon Color</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.icon_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.icon_color" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Icon Background Color --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Icon Container Background</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.icon_bg_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.icon_bg_color" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- App Screen Background --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">App Canvas Background</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.app_bg_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.app_bg_color" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Card Background --}}
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700">Product Card & Modal Background</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.theme.card_bg_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0">
                                <input type="text" x-model="config.theme.card_bg_color" class="flex-1 px-3 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div x-show="activeTab === 'header'" class="space-y-6">
                
                {{-- 1. Logo Placement --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Navbar Logo Placement</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Position your store's Main Logo (uploaded under General Settings) in the top navbar.</p>
                        </div>
                        @if(!empty($mainLogoUrl))
                            <div class="p-1.5 bg-gray-50 border border-gray-200 rounded-lg">
                                <img src="{{ $mainLogoUrl }}" alt="Main Logo" class="h-6 max-w-[90px] object-contain">
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Left Aligned --}}
                        <div @click="config.header.logo_alignment = 'left'" 
                             class="p-4 rounded-xl border cursor-pointer transition flex items-center space-x-3.5"
                             :class="config.header.logo_alignment === 'left' ? 'border-black ring-2 ring-black bg-gray-50/70' : 'border-gray-200 hover:border-gray-300 bg-white'">
                            <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0 text-gray-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h7"></path></svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Left Aligned</span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.header.logo_alignment === 'left' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.header.logo_alignment === 'left'"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">Brand logo on the left with search and action icons on the right.</p>
                            </div>
                        </div>

                        {{-- Center Aligned --}}
                        <div @click="config.header.logo_alignment = 'center'" 
                             class="p-4 rounded-xl border cursor-pointer transition flex items-center space-x-3.5"
                             :class="config.header.logo_alignment === 'center' ? 'border-black ring-2 ring-black bg-gray-50/70' : 'border-gray-200 hover:border-gray-300 bg-white'">
                            <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0 text-gray-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M9 18h6"></path></svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-900">Center Aligned</span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.header.logo_alignment === 'center' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.header.logo_alignment === 'center'"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-0.5">High-fashion luxury look with the Main Logo centered.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Search Engine Provider: Regular vs Algolia --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-sm font-black text-gray-900 tracking-tight">Search Engine Technology</h3>
                        <p class="text-xs text-gray-500 mt-0.5">When users tap the search icon in the navbar, this engine seamlessly handles their search. (No technical switcher is exposed to the user).</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Regular Search --}}
                        <div @click="config.header.search_provider = 'regular'" 
                             class="p-4 rounded-xl border cursor-pointer transition flex flex-col justify-between"
                             :class="config.header.search_provider === 'regular' ? 'border-black ring-2 ring-black bg-gray-50/70' : 'border-gray-200 hover:border-gray-300 bg-white'">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-gray-200 text-gray-800">
                                        Native SQL
                                    </span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.header.search_provider === 'regular' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.header.search_provider === 'regular'"></span>
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-gray-900">Regular Search (Database)</h4>
                                <p class="text-[11px] text-gray-500 leading-relaxed">Direct queries against your database with category, SKU, and title matching.</p>
                            </div>
                        </div>

                        {{-- Algolia Search --}}
                        <div @click="config.header.search_provider = 'algolia'" 
                             class="p-4 rounded-xl border cursor-pointer transition flex flex-col justify-between"
                             :class="config.header.search_provider === 'algolia' ? 'border-blue-600 ring-2 ring-blue-600 bg-blue-50/40' : 'border-gray-200 hover:border-gray-300 bg-white'">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700">
                                        ⚡ Algolia Instant
                                    </span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.header.search_provider === 'algolia' ? 'border-blue-600' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-blue-600" x-show="config.header.search_provider === 'algolia'"></span>
                                    </span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <h4 class="text-xs font-black text-gray-900">Algolia Search (From Integrations)</h4>
                                    @if($isAlgoliaConfigured)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800">ACTIVE</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800">NOT CONFIGURED</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-500 leading-relaxed">Lightning-fast millisecond search with AI typo tolerance, highlighting, and relevance ranking.</p>
                            </div>

                            @if(!$isAlgoliaConfigured)
                                <div class="mt-3 pt-3 border-t border-amber-200/60 text-[10px] text-amber-800">
                                    ⚠️ Algolia is not yet connected in Integrations. 
                                    <a href="/occ/integrations" target="_blank" class="underline font-bold hover:text-black">Configure Algolia Keys &rarr;</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── TAB 2.5: EXPLORE & MENU ARCHITECTURE ── --}}
            <div x-show="activeTab === 'explore_menu'" class="space-y-6">
                
                {{-- Store Navbar Sync Status & Settings --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-100">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm font-black text-gray-900 tracking-tight">Online Store Navbar Synchronization</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-100 text-emerald-800">
                                    OTA Enabled
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Connects directly to <a href="{{ route('admin.online-store.navbar-settings.index') }}" target="_blank" class="font-bold text-black underline">/occ/online-store/navbar-settings</a>. Changes published there automatically flow to mobile.
                            </p>
                        </div>

                        <a href="{{ route('admin.online-store.navbar-settings.index') }}" target="_blank" class="px-3.5 py-2 bg-gray-100 hover:bg-black hover:text-white text-gray-800 text-xs font-bold rounded-xl transition inline-flex items-center space-x-1.5 flex-shrink-0">
                            <span>Open Store Navbar Studio</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </a>
                    </div>

                    {{-- Sync Toggle --}}
                    <div class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 bg-gray-50/70">
                        <div class="space-y-0.5 pr-4">
                            <label class="text-xs font-black text-gray-900">Sync with Website Navbar Settings</label>
                            <p class="text-[11px] text-gray-500">
                                When enabled, the mobile app's Explore navigation catalog automatically renders the menu structure built in the Online Store Navbar Studio.
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                            <input type="checkbox" x-model="config.explore_menu.sync_with_store_navbar" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </label>
                    </div>

                    {{-- Explore Layout Style Picker --}}
                    <div class="space-y-2 pt-2">
                        <label class="text-xs font-black uppercase tracking-wider text-gray-700">Explore Display Layout Style</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            {{-- Accordion Style --}}
                            <div @click="config.explore_menu.style = 'accordion'" 
                                 class="p-4 rounded-xl border cursor-pointer transition text-left"
                                 :class="config.explore_menu.style === 'accordion' ? 'border-black ring-2 ring-black bg-gray-50' : 'border-gray-200 hover:border-gray-300 bg-white'">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-lg">🗂️</span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.explore_menu.style === 'accordion' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.explore_menu.style === 'accordion'"></span>
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-gray-900">Expandable Accordion</h4>
                                <p class="text-[10px] text-gray-500 mt-1 leading-relaxed">Luxury collapsibles per department with high-fashion typography and subcategory cards.</p>
                            </div>

                            {{-- Segmented Tabs --}}
                            <div @click="config.explore_menu.style = 'tabs'" 
                                 class="p-4 rounded-xl border cursor-pointer transition text-left"
                                 :class="config.explore_menu.style === 'tabs' ? 'border-black ring-2 ring-black bg-gray-50' : 'border-gray-200 hover:border-gray-300 bg-white'">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-lg">📑</span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.explore_menu.style === 'tabs' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.explore_menu.style === 'tabs'"></span>
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-gray-900">Top Segmented Tabs</h4>
                                <p class="text-[10px] text-gray-500 mt-1 leading-relaxed">Horizontal department pills with swipeable category grids underneath.</p>
                            </div>

                            {{-- Visual Grid Cards --}}
                            <div @click="config.explore_menu.style = 'cards'" 
                                 class="p-4 rounded-xl border cursor-pointer transition text-left"
                                 :class="config.explore_menu.style === 'cards' ? 'border-black ring-2 ring-black bg-gray-50' : 'border-gray-200 hover:border-gray-300 bg-white'">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-lg">🖼️</span>
                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center" :class="config.explore_menu.style === 'cards' ? 'border-black' : 'border-gray-300'">
                                        <span class="w-2 h-2 rounded-full bg-black" x-show="config.explore_menu.style === 'cards'"></span>
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-gray-900">Visual Editorial Cards</h4>
                                <p class="text-[10px] text-gray-500 mt-1 leading-relaxed">Full-width photographic collection banners with tap-to-expand drawers.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Search Bar on Explore Screen --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Explore Search Bar</h3>
                            <p class="text-xs text-gray-500">Allow customers to instantly search categories and catalog items directly from Explore.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" x-model="config.explore_menu.show_search" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </label>
                    </div>

                    <div x-show="config.explore_menu.show_search" class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-gray-600">Search Placeholder Text</label>
                        <input type="text" x-model="config.explore_menu.search_placeholder" 
                               class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl border border-gray-300 focus:border-black focus:ring-0 outline-none">
                    </div>
                </div>

                {{-- Live Menu Tree Preview from Store Navbar --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Active Menu Tree Hierarchy</h3>
                            <p class="text-xs text-gray-500">Live preview of menu nodes pulled from your Online Store Navbar Settings.</p>
                        </div>
                        <button type="button" 
                                @click="config.explore_menu.items = storeNavbarMenu; alert('Refreshed menu tree from Store Navbar Settings!')" 
                                class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-lg transition inline-flex items-center space-x-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            <span>Sync Latest Navbar</span>
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, iIdx) in (config.explore_menu.items || [])" :key="item.id || iIdx">
                            <div class="border border-gray-200 rounded-xl overflow-hidden bg-gray-50/50">
                                <div class="p-3.5 bg-gray-100/70 border-b border-gray-200 flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-6 h-6 rounded-lg bg-gray-900 text-white text-[10px] font-black flex items-center justify-center" x-text="iIdx + 1"></span>
                                        <span class="text-xs font-black text-gray-900" x-text="item.title || 'Untitled Menu'"></span>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-violet-100 text-violet-800" x-text="item.type"></span>
                                    </div>
                                    <span class="text-[10px] text-gray-500 font-bold" x-text="(item.groups ? item.groups.length : 0) + ' Groups'"></span>
                                </div>

                                <div class="p-3 space-y-2">
                                    <template x-for="(grp, gIdx) in (item.groups || [])" :key="grp.id || gIdx">
                                        <div class="p-2.5 rounded-lg bg-white border border-gray-200 space-y-1.5">
                                            <div class="flex items-center justify-between text-xs font-bold text-gray-800">
                                                <div class="flex items-center space-x-1.5">
                                                    <span class="text-gray-400">📁</span>
                                                    <span x-text="grp.title || 'Group'"></span>
                                                </div>
                                                <span class="text-[10px] font-mono text-gray-400" x-text="(grp.items ? grp.items.length : 0) + ' items'"></span>
                                            </div>

                                            <div class="pl-4 flex flex-wrap gap-1.5 pt-1">
                                                <template x-for="(sub, sIdx) in (grp.items || [])" :key="sub.id || sIdx">
                                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-[10px] font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                                        <span class="font-bold text-gray-900 mr-1" x-text="sub.title"></span>
                                                        <span class="text-[8px] font-mono uppercase text-gray-400" x-text="'(' + sub.type + ')'"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>

            {{-- ── TAB 4: BOTTOM NAVIGATION BAR ── --}}
            <div x-show="activeTab === 'bottom_nav'" class="space-y-6">
                
                {{-- Bar Styling --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Navigation Bar Colors & Borders</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Customize the mobile bottom navigation bar palette and active indicator states.</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        {{-- Bar Background --}}
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700 block">Bar Background</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.bottom_nav.bg_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0 flex-shrink-0">
                                <input type="text" x-model="config.bottom_nav.bg_color" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Border Color --}}
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700 block">Top Border Color</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.bottom_nav.border_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0 flex-shrink-0">
                                <input type="text" x-model="config.bottom_nav.border_color" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Active Tab Color --}}
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700 block">Active Tab Highlight</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.bottom_nav.active_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0 flex-shrink-0">
                                <input type="text" x-model="config.bottom_nav.active_color" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>

                        {{-- Inactive Tab Color --}}
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-700 block">Inactive Icon & Label</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" x-model="config.bottom_nav.inactive_color" class="w-8 h-8 rounded-lg cursor-pointer border-0 bg-transparent p-0 flex-shrink-0">
                                <input type="text" x-model="config.bottom_nav.inactive_color" class="w-full px-2.5 py-1.5 rounded-lg border border-gray-300 font-mono text-xs font-bold uppercase">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Navigation Tabs & Icon Selectors --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Navigation Tabs & Icons (<span x-text="(config.bottom_nav.tabs || []).length"></span>)</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Customize labels and assign luxury vector icons to each core application tab.</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(tab, idx) in config.bottom_nav.tabs" :key="tab.id">
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/60 hover:bg-gray-50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center space-x-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center flex-shrink-0 font-mono font-black text-xs shadow-2xs" x-text="'0' + (idx + 1)"></div>
                                    
                                    {{-- Active Icon Visual Glyph Box --}}
                                    <div class="w-10 h-10 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-900 shadow-2xs flex-shrink-0">
                                        <template x-if="tab.icon.includes('home')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                                        </template>
                                        <template x-if="tab.icon.includes('grid') || tab.icon.includes('category') || tab.icon.includes('explore')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                        </template>
                                        <template x-if="tab.icon.includes('bag') || tab.icon.includes('cart') || tab.icon.includes('mall')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                        </template>
                                        <template x-if="tab.icon.includes('person') || tab.icon.includes('shield') || tab.icon.includes('user')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                        </template>
                                        <template x-if="tab.icon.includes('favorite') || tab.icon.includes('bookmark')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                        </template>
                                        <template x-if="tab.icon.includes('search')">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                        </template>
                                    </div>

                                    <div>
                                        <p class="text-xs font-bold text-gray-900" x-text="tab.label"></p>
                                        <p class="text-[10px] text-gray-500 font-mono mt-0.5" x-text="'Tab ID: ' + tab.id + ' • Icon: ' + tab.icon"></p>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2.5">
                                    {{-- Custom Label Input --}}
                                    <div class="relative">
                                        <input type="text" x-model="tab.label" placeholder="Tab Label" 
                                               class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-gray-300 w-32 focus:border-black focus:ring-0 outline-none">
                                    </div>

                                    {{-- Open Icon Selector Modal Button --}}
                                    <button type="button" @click="iconPickerTabIdx = idx" 
                                            class="px-3.5 py-2 bg-white hover:bg-gray-100 border border-gray-300 text-gray-800 text-xs font-bold rounded-xl transition inline-flex items-center space-x-1.5 shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        <span>Change Icon</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>

            {{-- ── TAB 5: HOME FEED SECTIONS ── --}}
            <div x-show="activeTab === 'home_sections'" class="space-y-6">
                
                {{-- Hero Banner to Dedicated Page --}}
                <div class="bg-gradient-to-r from-gray-900 via-black to-gray-900 rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center space-x-2">
                            <span class="text-xl">✨</span>
                            <h3 class="text-sm font-black uppercase tracking-wider text-white">Dedicated App Home Page Studio</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-[#C5A880] text-black">Recommended</span>
                        </div>
                        <p class="text-xs text-gray-300 max-w-xl leading-relaxed">
                            For complete drag-and-drop reordering, slide image uploads, hero sliders, continuous loop marquees, and category guide styles, use the dedicated App Home Page Studio.
                        </p>
                    </div>
                    <a href="{{ route('admin.mobile-app.home-designer') }}" class="px-5 py-2.5 bg-white text-black hover:bg-gray-100 text-xs font-black rounded-xl transition flex-shrink-0 inline-flex items-center space-x-1.5 shadow-sm">
                        <span>Open App Home Page Studio</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                </div>

                {{-- Live Home Sections Feed Manager --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 tracking-tight">Active Home Feed Sections (<span x-text="(config.home_sections || []).length"></span>)</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Toggle visibility, quick-edit titles, and reorder sections in the home feed.</p>
                        </div>
                        <a href="{{ route('admin.mobile-app.home-designer') }}" class="text-xs font-bold text-black underline hover:text-gray-600">
                            + Add New Section &rarr;
                        </a>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(sec, sIdx) in (config.home_sections || [])" :key="sec.id || sIdx">
                            <div class="p-4 rounded-xl border border-gray-200/90 bg-gray-50/40 hover:bg-gray-50 transition space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3 min-w-0">
                                        <span class="text-xs font-mono font-bold text-gray-400 w-5 text-center flex-shrink-0" x-text="sIdx + 1"></span>
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-2xs"
                                             :class="{
                                                 'bg-purple-100 text-purple-800': sec.type === 'hero_slider',
                                                 'bg-blue-100 text-blue-800': sec.type === 'category_grid',
                                                 'bg-emerald-100 text-emerald-800': sec.type === 'product_carousel',
                                                 'bg-amber-100 text-amber-800': sec.type === 'image_banner',
                                                 'bg-rose-100 text-rose-800': sec.type === 'split_banner',
                                                 'bg-gray-900 text-white': sec.type === 'announcement_marquee',
                                                 'bg-teal-100 text-teal-800': sec.type === 'feature_highlights'
                                             }">
                                            <span x-text="sec.type === 'hero_slider' ? '🌄' : (sec.type === 'category_grid' ? '🗂️' : (sec.type === 'product_carousel' ? '🛍️' : (sec.type === 'image_banner' ? '🖼️' : (sec.type === 'split_banner' ? '⚖️' : (sec.type === 'announcement_marquee' ? '📢' : '✨')))))"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center space-x-2">
                                                <h4 class="text-xs font-black text-gray-900 truncate" x-text="sec.type === 'hero_slider' ? 'Hero Slider' : (sec.type === 'announcement_marquee' ? 'Announcement Marquee' : (sec.title || sec.type.toUpperCase()))"></h4>
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-gray-200 text-gray-700 uppercase" x-text="sec.type.replace('_', ' ')"></span>
                                            </div>
                                            <p class="text-[10px] text-gray-500 truncate" x-text="sec.type === 'hero_slider' ? ((sec.items || []).length + ' slides') : (sec.subtitle || 'Active in home feed')"></p>
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-2 flex-shrink-0">
                                        {{-- Active Toggle --}}
                                        <button type="button" @click="sec.is_active = !sec.is_active"
                                                :class="sec.is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-200 text-gray-400 hover:bg-gray-300'"
                                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition uppercase tracking-wider"
                                                x-text="sec.is_active ? 'Active' : 'Hidden'">
                                        </button>

                                        {{-- Move Up --}}
                                        <button type="button" @click="moveHomeSectionUp(sIdx)" :disabled="sIdx === 0"
                                                class="p-1 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200 disabled:opacity-20 transition" title="Move Up">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                        </button>

                                        {{-- Move Down --}}
                                        <button type="button" @click="moveHomeSectionDown(sIdx)" :disabled="sIdx === (config.home_sections.length - 1)"
                                                class="p-1 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200 disabled:opacity-20 transition" title="Move Down">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Inline Quick Editor for this section --}}
                                <div class="pt-2 border-t border-gray-200/60 grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="sec.type !== 'hero_slider' && sec.type !== 'announcement_marquee'">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-gray-600 mb-1">Section Title</label>
                                        <input type="text" x-model="sec.title" placeholder="e.g. Curated Collections" 
                                               class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-300 focus:border-black focus:ring-0 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-gray-600 mb-1">Subtitle</label>
                                        <input type="text" x-model="sec.subtitle" placeholder="e.g. Handcrafted Silks" 
                                               class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-300 focus:border-black focus:ring-0 outline-none">
                                    </div>
                                </div>

                                {{-- Announcement Marquee Ticker Quick Text --}}
                                <div class="pt-2 border-t border-gray-200/60" x-show="sec.type === 'announcement_marquee'">
                                    <label class="block text-[10px] font-bold uppercase text-gray-600 mb-1">Announcement Ticker Text</label>
                                    <input type="text" x-model="sec.title" placeholder="e.g. FLASH SALE: 20% OFF ALL CAPSULES" 
                                           class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-300 focus:border-black focus:ring-0 outline-none">
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>

        </div>

            {{-- ── RIGHT: LIVE PHONE SIMULATOR (5 COLS) ── --}}
        <div class="lg:col-span-5 sticky top-6">
            <div class="bg-gray-900 rounded-[44px] p-4 shadow-2xl border-4 border-gray-800 max-w-sm mx-auto">
                {{-- Phone Screen Frame --}}
                <div class="rounded-[36px] overflow-hidden flex flex-col h-[650px] relative transition-colors duration-300" :style="'background-color: ' + config.theme.app_bg_color">
                    
                    {{-- Status Bar Mockup --}}
                    <div class="pt-3 px-6 pb-2 flex justify-between items-center text-[11px] font-bold" :style="'color: ' + config.theme.primary_text">
                        <span>9:41</span>
                        <div class="w-20 h-4 bg-black rounded-full mx-auto"></div>
                        <div class="flex items-center space-x-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zm6-4a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zm6-3a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/></svg>
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a8 8 0 100 16 8 8 0 000-16zm1 4a1 1 0 10-2 0v4a1 1 0 001 1h3a1 1 0 100-2h-2V6z" clip-rule="evenodd"/></svg>
                        </div>
                    </div>

                    {{-- Screen Switcher Pill on Simulator --}}
                    <div class="px-5 py-1.5 bg-black/5 border-b border-gray-200/50 flex items-center justify-between text-[10px] font-bold">
                        <span class="text-gray-400">Simulator View:</span>
                        <div class="flex items-center space-x-1 bg-gray-200/70 p-0.5 rounded-lg">
                            <button type="button" @click="simScreen = 'home'" :class="simScreen === 'home' ? 'bg-white text-black shadow-sm' : 'text-gray-500 hover:text-black'" class="px-2 py-0.5 rounded text-[9px] font-bold transition">Home</button>
                            <button type="button" @click="simScreen = 'explore'" :class="simScreen === 'explore' ? 'bg-white text-black shadow-sm' : 'text-gray-500 hover:text-black'" class="px-2 py-0.5 rounded text-[9px] font-bold transition">Explore</button>
                        </div>
                    </div>

                    {{-- Mock App Header (HOME) --}}
                    <div x-show="simScreen === 'home'" class="px-5 py-2.5 flex items-center border-b transition-all" :style="'border-color: ' + config.theme.card_border_color">
                        <template x-if="config.header && config.header.logo_alignment === 'center'">
                            <div class="flex items-center justify-between w-full">
                                <div class="w-7 h-7"></div>
                                <div class="flex-1 flex justify-center">
                                    @if(!empty($mainLogoUrl))
                                        <img src="{{ $mainLogoUrl }}" alt="Main Logo" class="h-6 max-w-[120px] object-contain">
                                    @else
                                        <span class="text-xs font-black tracking-widest uppercase font-serif" :style="'color: ' + config.theme.primary_text">VYORA</span>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="!config.header || config.header.logo_alignment !== 'center'">
                            <div class="flex items-center justify-between w-full">
                                <div>
                                    @if(!empty($mainLogoUrl))
                                        <img src="{{ $mainLogoUrl }}" alt="Main Logo" class="h-6 max-w-[120px] object-contain">
                                    @else
                                        <span class="text-xs font-black tracking-widest uppercase font-serif" :style="'color: ' + config.theme.primary_text">VYORA</span>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Mock App Header (EXPLORE) --}}
                    <div x-show="simScreen === 'explore'" class="px-5 py-2.5 flex items-center justify-between border-b transition-all" :style="'border-color: ' + config.theme.card_border_color">
                        <span class="text-xs font-black tracking-widest uppercase font-serif" :style="'color: ' + config.theme.primary_text">EXPLORE</span>
                        <div class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                        </div>
                    </div>

                    {{-- Scrollable Mock Content (HOME) --}}
                    <div x-show="simScreen === 'home'" class="flex-1 overflow-y-auto p-3.5 space-y-3.5">
                        
                        <template x-for="(sec, sIdx) in (config.home_sections || [])" :key="sec.id || sIdx">
                            <div x-show="sec.is_active" class="space-y-2">
                                
                                {{-- 1. Hero Slider --}}
                                <template x-if="sec.type === 'hero_slider'">
                                    <div class="rounded-2xl overflow-hidden relative shadow-sm h-48 bg-gray-200">
                                        <template x-if="sec.items && sec.items[0]">
                                            <div class="w-full h-full relative">
                                                <img :src="sec.items[0].image_url" class="w-full h-full object-cover">
                                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent p-4 flex flex-col justify-end text-white">
                                                    <span class="text-[9px] uppercase font-bold tracking-widest text-[#C5A880]">COLLECTION</span>
                                                    <h4 class="text-xs font-black tracking-tight mt-0.5" x-text="sec.items[0].title"></h4>
                                                    <p class="text-[10px] text-gray-300 line-clamp-1 mt-0.5" x-text="sec.items[0].subtitle"></p>
                                                    <button type="button" class="mt-2.5 px-3 py-1 rounded-full text-[9px] font-bold tracking-wider uppercase transition-colors inline-flex items-center space-x-1 w-max"
                                                            :style="'background-color: ' + config.theme.primary_button_bg + '; color: ' + config.theme.primary_button_text">
                                                        <span x-text="sec.items[0].button_text || 'EXPLORE'"></span>
                                                        <span>›</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- 2. Announcement Marquee --}}
                                <template x-if="sec.type === 'announcement_marquee'">
                                    <div class="py-2 px-3 text-[10px] font-black uppercase tracking-wider text-center overflow-hidden whitespace-nowrap rounded-lg"
                                         :style="'background-color: ' + (sec.bg_color || '#000000') + '; color: ' + (sec.text_color || '#FFFFFF')"
                                         x-text="sec.title || 'EXCLUSIVE LUXURY CAPSULE • COMPLIMENTARY EXPRESS DELIVERY'">
                                    </div>
                                </template>

                                {{-- 3. Category Grid --}}
                                <template x-if="sec.type === 'category_grid'">
                                    <div class="space-y-2">
                                        <div class="flex justify-between items-center" x-show="sec.title">
                                            <span class="text-[11px] font-black uppercase tracking-wider" :style="'color: ' + config.theme.primary_text" x-text="sec.title || 'Curated Collections'"></span>
                                            <span class="text-[9px] font-bold" :style="'color: ' + config.theme.secondary_text">View All</span>
                                        </div>
                                        <div :class="(sec.layout === 'grid') ? 'grid grid-cols-4 gap-2 text-center' : 'flex space-x-2.5 overflow-x-auto no-scrollbar py-0.5'">
                                            <template x-for="c in ((sec.items && sec.items.length) ? sec.items : [ {name: 'Women'}, {name: 'Men'}, {name: 'Jewelry'}, {name: 'Shoes'} ])" :key="c.slug || c.name">
                                                <div :class="(sec.layout === 'grid') ? 'space-y-1' : 'flex-shrink-0 w-14 text-center space-y-1'">
                                                    <div class="w-11 h-11 rounded-full mx-auto flex items-center justify-center overflow-hidden shadow-2xs border border-gray-100"
                                                         :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                                        <template x-if="c.image_url">
                                                            <img :src="c.image_url" class="w-full h-full object-cover">
                                                        </template>
                                                        <template x-if="!c.image_url">
                                                            <span class="text-[10px] font-black" x-text="c.name.substring(0, 1)"></span>
                                                        </template>
                                                    </div>
                                                    <span class="text-[9px] font-bold block truncate" :style="'color: ' + config.theme.primary_text" x-text="c.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- 4. Image Banner --}}
                                <template x-if="sec.type === 'image_banner'">
                                    <div class="rounded-2xl overflow-hidden relative shadow-xs h-36 bg-gray-200">
                                        <template x-if="sec.image_url">
                                            <img :src="sec.image_url" class="w-full h-full object-cover">
                                        </template>
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent p-3.5 flex flex-col justify-end text-white">
                                            <h4 class="text-xs font-black tracking-tight" x-text="sec.title"></h4>
                                            <p class="text-[9px] text-gray-300 mt-0.5 line-clamp-1" x-text="sec.subtitle"></p>
                                            <button type="button" class="mt-2 px-3 py-1 rounded-lg bg-white text-black text-[9px] font-bold uppercase w-max" x-text="sec.button_text || 'SHOP NOW'"></button>
                                        </div>
                                    </div>
                                </template>

                                {{-- 5. Product Carousel --}}
                                <template x-if="sec.type === 'product_carousel'">
                                    <div class="space-y-2">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[11px] font-black uppercase tracking-wider" :style="'color: ' + config.theme.primary_text" x-text="sec.title || 'New Arrivals'"></span>
                                            <span class="text-[9px] font-bold" :style="'color: ' + config.theme.secondary_text">View All</span>
                                        </div>
                                        <div class="p-3 rounded-2xl border transition-colors shadow-sm space-y-2" :style="'background-color: ' + config.theme.card_bg_color + '; border-color: ' + config.theme.card_border_color">
                                            <div class="flex items-center space-x-3">
                                                <img src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?q=80&w=300" class="w-12 h-14 object-cover rounded-xl bg-gray-100 flex-shrink-0">
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-[9px] font-bold uppercase tracking-wider" :style="'color: ' + config.theme.secondary_text">COUTURE READY</p>
                                                    <p class="text-xs font-black truncate" :style="'color: ' + config.theme.primary_text">Silk Halter Evening Gown</p>
                                                    <p class="text-xs font-bold mt-0.5" :style="'color: ' + config.theme.primary_text">₹18,490</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                            </div>
                        </template>

                    </div>

                    {{-- Scrollable Mock Content (EXPLORE) --}}
                    <div x-show="simScreen === 'explore'" class="flex-1 overflow-y-auto p-4 space-y-3.5">
                        {{-- Top Search Bar Mockup --}}
                        <div x-show="config.explore_menu && config.explore_menu.show_search" class="w-full px-3.5 py-2.5 rounded-xl border flex items-center space-x-2.5 shadow-sm transition-colors" :style="'background-color: ' + config.theme.card_bg_color + '; border-color: ' + config.theme.card_border_color">
                            <svg class="w-3.5 h-3.5" :style="'color: ' + config.theme.secondary_text" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <span class="text-[11px] font-medium truncate" :style="'color: ' + config.theme.secondary_text" x-text="config.explore_menu.search_placeholder || 'Search categories, collections...'"></span>
                        </div>

                        {{-- Accordion Sections --}}
                        <div class="space-y-2.5">
                            <template x-for="(item, mIdx) in (config.explore_menu.items || [])" :key="item.id || mIdx">
                                <div class="rounded-xl border transition-all overflow-hidden shadow-sm" :style="'background-color: ' + config.theme.card_bg_color + '; border-color: ' + config.theme.card_border_color">
                                    {{-- Accordion Header Button --}}
                                    <div @click="activeAccordionIdx = (activeAccordionIdx === mIdx ? null : mIdx)" class="p-3 flex items-center justify-between cursor-pointer select-none">
                                        <div class="flex items-center space-x-2.5">
                                            <div class="w-7 h-7 rounded-lg flex items-center justify-center font-serif text-[10px] font-black" :style="'background-color: ' + config.theme.icon_bg_color + '; color: ' + config.theme.icon_color">
                                                <span x-text="(item.title || 'M').charAt(0).toUpperCase()"></span>
                                            </div>
                                            <div>
                                                <h4 class="text-xs font-black tracking-tight" :style="'color: ' + config.theme.primary_text" x-text="item.title || 'Menu Item'"></h4>
                                                <p class="text-[9px] font-medium" :style="'color: ' + config.theme.secondary_text" x-text="(item.groups ? item.groups.length : 0) + ' curated departments'"></p>
                                            </div>
                                        </div>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="activeAccordionIdx === mIdx ? 'rotate-180' : ''" :style="'color: ' + config.theme.primary_text" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </div>

                                    {{-- Expanded Items Drawer --}}
                                    <div x-show="activeAccordionIdx === mIdx" class="border-t px-3 py-2 space-y-3 bg-gray-50/50" :style="'border-color: ' + config.theme.card_border_color">
                                        <template x-for="(grp, gIdx) in (item.groups || [])" :key="grp.id || gIdx">
                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between px-1">
                                                    <span class="text-[9px] font-black uppercase tracking-wider" :style="'color: ' + config.theme.secondary_text" x-text="grp.title"></span>
                                                    <span class="text-[8px] font-mono text-gray-400">VIEW ALL</span>
                                                </div>

                                                <div class="space-y-1">
                                                    <template x-for="(sub, sIdx) in (grp.items || [])" :key="sub.id || sIdx">
                                                        <div class="flex items-center justify-between p-2 rounded-lg bg-white border border-gray-100 hover:border-gray-300 transition-colors">
                                                            <div class="flex items-center space-x-2">
                                                                <template x-if="sub.image_url">
                                                                    <img :src="sub.image_url" class="w-6 h-6 rounded-md object-cover bg-gray-100 flex-shrink-0">
                                                                </template>
                                                                <template x-if="!sub.image_url">
                                                                    <div class="w-6 h-6 rounded-md bg-stone-100 flex items-center justify-center text-[9px] text-stone-500 font-bold">#</div>
                                                                </template>
                                                                <span class="text-[10px] font-bold text-gray-800" x-text="sub.title"></span>
                                                            </div>
                                                            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Mock Bottom Navigation Bar (Live dynamic colors & tabs) --}}
                    <div class="border-t py-2 px-3 flex justify-around items-center transition-colors z-20" :style="'background-color: ' + config.bottom_nav.bg_color + '; border-color: ' + (config.bottom_nav.border_color || '#EBE8E2')">
                        <template x-for="(tab, tIdx) in config.bottom_nav.tabs" :key="tab.id">
                            <div @click="if (tab.id === 'explore') simScreen = 'explore'; else if (tab.id === 'home') simScreen = 'home';" class="flex flex-col items-center justify-center space-y-0.5 cursor-pointer">
                                {{-- Tab Icon Mockup --}}
                                <div class="w-5 h-5 flex items-center justify-center" :style="'color: ' + (((tab.id === 'home' && simScreen === 'home') || (tab.id === 'explore' && simScreen === 'explore')) ? config.bottom_nav.active_color : config.bottom_nav.inactive_color)">
                                    <template x-if="tab.icon.includes('home')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                                    </template>
                                    <template x-if="tab.icon.includes('grid') || tab.icon.includes('explore')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                    </template>
                                    <template x-if="tab.icon.includes('bag') || tab.icon.includes('cart') || tab.icon.includes('mall')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                    </template>
                                    <template x-if="tab.icon.includes('person') || tab.icon.includes('shield') || tab.icon.includes('user')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    </template>
                                </div>
                                <span class="text-[9px] font-bold" :style="'color: ' + (((tab.id === 'home' && simScreen === 'home') || (tab.id === 'explore' && simScreen === 'explore')) ? config.bottom_nav.active_color : config.bottom_nav.inactive_color)" x-text="tab.label"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Home Gesture Bar --}}
                    <div class="h-4 bg-transparent flex justify-center items-center">
                        <div class="w-24 h-1 bg-gray-400/60 rounded-full"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Icon Picker Modal --}}
    <div x-show="iconPickerTabIdx !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
        <div @click.away="iconPickerTabIdx = null" class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div>
                    <h3 class="text-base font-black text-gray-900">Select Navigation Icon</h3>
                    <p class="text-xs text-gray-500">Pick an iconography glyph for this navigation tab.</p>
                </div>
                <button type="button" @click="iconPickerTabIdx = null" class="text-gray-400 hover:text-black">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 max-h-80 overflow-y-auto p-1">
                <template x-for="icon in availableIcons" :key="icon.id">
                    <button type="button" 
                            @click="if (iconPickerTabIdx !== null) { config.bottom_nav.tabs[iconPickerTabIdx].icon = icon.id; iconPickerTabIdx = null; }" 
                            class="p-3 rounded-xl border border-gray-200 hover:border-black hover:bg-gray-50 transition text-center flex flex-col items-center space-y-2 group">
                        <div class="w-10 h-10 rounded-xl bg-gray-100 group-hover:bg-black group-hover:text-white flex items-center justify-center transition-colors">
                            <template x-if="icon.id.includes('home')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            </template>
                            <template x-if="icon.id.includes('grid') || icon.id.includes('category') || icon.id.includes('explore')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                            </template>
                            <template x-if="icon.id.includes('search')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </template>
                            <template x-if="icon.id.includes('bag') || icon.id.includes('cart') || icon.id.includes('mall')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            </template>
                            <template x-if="icon.id.includes('person') || icon.id.includes('account') || icon.id.includes('shield')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </template>
                            <template x-if="icon.id.includes('favorite') || icon.id.includes('bookmark')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                            </template>
                        </div>
                        <span class="text-[10px] font-bold text-gray-800" x-text="icon.name"></span>
                    </button>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection
