@extends('layouts.admin')

@section('header', 'Mobile App - Home Page Studio & OTA Designer')

@section('content')
<div class="w-full space-y-6 pb-24" x-data="{
    sections: {{ json_encode($uiConfig['home_sections'] ?? [], JSON_UNESCAPED_SLASHES) }},
    activeSectionIdx: 0,
    showAddModal: false,
    isSaving: false,
    isPublishing: false,
    isUploading: false,
    uiVersion: '{{ $uiVersion }}',
    lastPublishedAt: '{{ $lastPublishedAt ?? 'Never' }}',
    headerConfig: {{ json_encode($uiConfig['header'] ?? ['logo_alignment' => 'left'], JSON_UNESCAPED_SLASHES) }},
    themeConfig: {{ json_encode($uiConfig['theme'] ?? [], JSON_UNESCAPED_SLASHES) }},
    categories: {{ json_encode($categories, JSON_UNESCAPED_SLASHES) }},
    products: {{ json_encode($products, JSON_UNESCAPED_SLASHES) }},
    toastMessage: '',
    showToast: false,

    selectedCategoryToAdd: '',

    addCategoryToGuide(section) {
        if (!this.selectedCategoryToAdd) return;
        const found = this.categories.find(c => c.slug === this.selectedCategoryToAdd);
        if (!found) return;
        if (!section.items) section.items = [];
        if (section.items.some(i => i.slug === found.slug)) {
            this.notify(found.name + ' is already in the guide');
            return;
        }
        section.items.push({
            id: found.id,
            name: found.name,
            slug: found.slug,
            image_url: found.image_url || ''
        });
        this.selectedCategoryToAdd = '';
        this.notify('Added ' + found.name + ' to guide');
    },

    addAllCategoriesToGuide(section) {
        if (!section.items) section.items = [];
        this.categories.forEach(c => {
            if (!section.items.some(i => i.slug === c.slug)) {
                section.items.push({
                    id: c.id,
                    name: c.name,
                    slug: c.slug,
                    image_url: c.image_url || ''
                });
            }
        });
        this.notify('All ' + this.categories.length + ' categories added');
    },

    moveCategoryUp(section, idx) {
        if (idx > 0 && section.items) {
            const item = section.items.splice(idx, 1)[0];
            section.items.splice(idx - 1, 0, item);
        }
    },

    moveCategoryDown(section, idx) {
        if (section.items && idx < section.items.length - 1) {
            const item = section.items.splice(idx, 1)[0];
            section.items.splice(idx + 1, 0, item);
        }
    },

    removeCategoryFromGuide(section, idx) {
        if (section.items) {
            section.items.splice(idx, 1);
        }
    },

    colorPresets: [
        { name: 'Pure White', hex: '#FFFFFF' },
        { name: 'Alabaster', hex: '#FAF9F6' },
        { name: 'Sand Cream', hex: '#F3F1EC' },
        { name: 'Champagne Gold', hex: '#C5A880' },
        { name: 'Luxury Onyx', hex: '#0F1115' },
        { name: 'Deep Black', hex: '#000000' }
    ],

    notify(msg) {
        this.toastMessage = msg;
        this.showToast = true;
        setTimeout(() => { this.showToast = false; }, 3500);
    },

    moveUp(index) {
        if (index > 0) {
            const item = this.sections.splice(index, 1)[0];
            this.sections.splice(index - 1, 0, item);
            this.activeSectionIdx = index - 1;
        }
    },

    moveDown(index) {
        if (index < this.sections.length - 1) {
            const item = this.sections.splice(index, 1)[0];
            this.sections.splice(index + 1, 0, item);
            this.activeSectionIdx = index + 1;
        }
    },

    removeSection(index) {
        if (confirm('Remove this section from the mobile home screen?')) {
            this.sections.splice(index, 1);
            if (this.activeSectionIdx >= this.sections.length) {
                this.activeSectionIdx = Math.max(0, this.sections.length - 1);
            }
        }
    },

    duplicateSection(index) {
        const copy = JSON.parse(JSON.stringify(this.sections[index]));
        copy.id = copy.type + '_' + Date.now();
        copy.title = (copy.title || 'Section') + ' (Copy)';
        this.sections.splice(index + 1, 0, copy);
        this.activeSectionIdx = index + 1;
        this.notify('Section duplicated');
    },

    addSection(type) {
        let newSec = {
            id: type + '_' + Date.now(),
            type: type,
            title: '',
            subtitle: '',
            is_active: true,
            bg_color: '#FFFFFF',
            text_color: '#14171A',
            items: []
        };

        if (type === 'hero_slider') {
            newSec.title = 'Featured Runway Collection';
            newSec.items = [{
                title: 'NEW SEASON ARRIVALS',
                subtitle: 'Discover the latest silhouettes and couture tailoring',
                button_text: 'EXPLORE COLLECTION',
                image_url: 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?q=80&w=1200',
                action_type: 'category',
                action_value: 'all'
            }];
        } else if (type === 'category_grid') {
            newSec.title = 'Curated Collections';
            newSec.layout = 'horizontal';
            newSec.bg_color = '#FAF9F6';
            newSec.items = this.categories.slice(0, 6).map(c => ({
                id: c.id,
                name: c.name,
                slug: c.slug,
                image_url: c.image_url || ''
            }));
        } else if (type === 'product_carousel') {
            newSec.title = 'Spotlight Products';
            newSec.subtitle = 'Handpicked by our stylists';
            newSec.action_type = 'featured';
            newSec.bg_color = '#FFFFFF';
        } else if (type === 'image_banner') {
            newSec.title = 'Editorial Spotlight';
            newSec.subtitle = 'Pure Mulberry Silk & Heavyweight Cottons';
            newSec.button_text = 'EXPLORE EDITORIAL';
            newSec.image_url = 'https://images.unsplash.com/photo-1445205170230-053b83016050?q=80&w=1200',
            newSec.action_type = 'category';
            newSec.action_value = 'all';
            newSec.bg_color = '#0F1115';
            newSec.text_color = '#FFFFFF';
        } else if (type === 'split_banner') {
            newSec.title = 'Seasonal Duos';
            newSec.bg_color = '#FAF9F6';
            newSec.items = [
                {
                    title: 'MEN COUTURE',
                    subtitle: 'Tailored Silks',
                    image_url: 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?q=80&w=600',
                    action_type: 'category',
                    action_value: 'men'
                },
                {
                    title: 'WOMEN ATELIER',
                    subtitle: 'Evening Gowns',
                    image_url: 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?q=80&w=600',
                    action_type: 'category',
                    action_value: 'women'
                }
            ];
        } else if (type === 'announcement_marquee') {
            newSec.title = 'COMPLIMENTARY WORLDWIDE EXPRESS SHIPPING ON ORDERS OVER ₹5,000 • 100% SECURE CHECKOUT';
            newSec.bg_color = '#000000';
            newSec.text_color = '#FFFFFF';
        } else if (type === 'feature_highlights') {
            newSec.title = 'The Vyora Experience';
            newSec.bg_color = '#FAF9F6';
            newSec.items = [
                { icon: 'diamond', title: 'Authenticity Guaranteed', subtitle: '100% verified materials' },
                { icon: 'local_shipping', title: 'Express Delivery', subtitle: 'Insured premium courier' },
                { icon: 'support_agent', title: '24/7 Concierge', subtitle: 'Dedicated personal stylist' }
            ];
        }

        this.sections.push(newSec);
        this.activeSectionIdx = this.sections.length - 1;
        this.showAddModal = false;
        this.notify('Added ' + type.replace('_', ' ').toUpperCase() + ' section');
    },

    async uploadImageFile(event, callback) {
        const file = event.target.files[0];
        if (!file) return;

        this.isUploading = true;
        const formData = new FormData();
        formData.append('image', file);
        formData.append('_token', '{{ csrf_token() }}');

        try {
            this.notify('Uploading image...');
            const res = await fetch('{{ route('admin.mobile-app.upload-image') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success && data.url) {
                callback(data.url);
                this.notify('Image uploaded successfully!');
            } else {
                alert(data.message || 'Image upload failed. Try another format.');
            }
        } catch (e) {
            alert('Error uploading image: ' + e.message);
        } finally {
            this.isUploading = false;
        }
    },

    async saveDraft() {
        this.isSaving = true;
        try {
            const res = await fetch('{{ route('admin.mobile-app.home-designer.save') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    home_sections: this.sections
                })
            });
            const data = await res.json();
            if (data.success) {
                this.notify('Draft saved successfully!');
            } else {
                alert(data.message || 'Failed to save draft.');
            }
        } catch (e) {
            alert('Error saving draft: ' + e.message);
        } finally {
            this.isSaving = false;
        }
    },

    async publishOta() {
        if (!confirm('Publish these Home Page changes to all live mobile apps via OTA? All users will see the update instantly.')) {
            return;
        }
        this.isPublishing = true;
        try {
            const res = await fetch('{{ route('admin.mobile-app.home-designer.publish') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    home_sections: this.sections
                })
            });
            const data = await res.json();
            if (data.success) {
                this.uiVersion = data.version;
                this.lastPublishedAt = data.last_published_at;
                this.notify('🚀 ' + data.message);
            } else {
                alert(data.message || 'Publishing failed.');
            }
        } catch (e) {
            alert('Error publishing OTA: ' + e.message);
        } finally {
            this.isPublishing = false;
        }
    }
}">

    {{-- ── Toast Notification ── --}}
    <div x-show="showToast" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-3"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-3"
         class="fixed bottom-6 right-6 z-50 bg-gray-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center space-x-3 text-sm font-semibold border border-gray-800"
         style="display: none;">
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
        <span x-text="toastMessage"></span>
    </div>

    {{-- ── Top Action Header Banner ── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm/90 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gray-900 text-white flex items-center justify-center font-bold text-xl shadow-xs flex-shrink-0">
                    📱
                </div>
                <div>
                    <div class="flex items-center space-x-2.5">
                        <h2 class="text-xl font-black text-gray-900 tracking-tight">Mobile App Home Page Studio</h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800">OTA Active</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Design the mobile feed, upload images, customize section colors, and publish Over-The-Air (OTA) instantly.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3 mt-3.5 text-xs text-gray-500">
                <span class="inline-flex items-center space-x-2 bg-gray-100/90 px-3 py-1.5 rounded-lg border border-gray-200/60 font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>OTA Build Version: <strong class="text-black font-bold" x-text="'v' + uiVersion"></strong></span>
                </span>
                <span class="text-gray-400">•</span>
                <span>Last Published: <strong class="text-gray-800 font-semibold" x-text="lastPublishedAt"></strong></span>
            </div>
        </div>

        <div class="flex items-center space-x-3 flex-shrink-0">
            <button type="button" @click="saveDraft()" :disabled="isSaving"
                    class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-800 font-bold text-xs transition-all shadow-xs flex items-center space-x-2 disabled:opacity-50">
                <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                <span x-text="isSaving ? 'Saving...' : 'Save Draft'"></span>
            </button>

            <button type="button" @click="publishOta()" :disabled="isPublishing"
                    class="px-5 py-2.5 rounded-xl bg-black hover:bg-gray-800 text-white font-bold text-xs transition-all shadow-sm flex items-center space-x-2 disabled:opacity-50">
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span x-text="isPublishing ? 'Pushing OTA...' : '🚀 Publish OTA to App'"></span>
            </button>
        </div>
    </div>

    {{-- ── Main Studio Grid (Editor + Simulator) ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- ── Left: Section List & Inspector (7 Cols) ── --}}
        <div class="lg:col-span-7 space-y-5">

            {{-- Section Controls & Add Bar --}}
            <div class="flex items-center justify-between bg-white rounded-2xl border border-gray-100 shadow-sm/90 p-4 shadow-xs">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-gray-800">Home Feed Layout</h3>
                    <p class="text-[11px] text-gray-500 mt-0.5"><span class="font-bold text-black" x-text="sections.length"></span> sections in order of appearance</p>
                </div>
                <button type="button" @click="showAddModal = true"
                        class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-black transition-all flex items-center space-x-2 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Add Section</span>
                </button>
            </div>

            {{-- Section List Accordion / Cards --}}
            <div class="space-y-3.5">
                <template x-for="(section, idx) in sections" :key="section.id || idx">
                    <div class="bg-white rounded-2xl border transition-all duration-200 shadow-xs overflow-hidden"
                         :class="activeSectionIdx === idx ? 'border-black ring-2 ring-black/10' : 'border-gray-200 hover:border-gray-300'">

                        {{-- Section Card Header Bar --}}
                        <div class="p-4 flex items-center justify-between cursor-pointer select-none transition-colors"
                             :class="activeSectionIdx === idx ? 'bg-gray-50/80 border-b border-gray-200/70' : 'bg-white hover:bg-gray-50/40'"
                             @click="activeSectionIdx = (activeSectionIdx === idx ? null : idx)">
                            
                            <div class="flex items-center space-x-3.5 min-w-0">
                                {{-- Drag Handle / Position --}}
                                <div class="flex items-center text-gray-400 font-mono text-xs font-bold w-5 text-center flex-shrink-0" x-text="idx + 1"></div>

                                {{-- Section Type Badge --}}
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-base flex-shrink-0 shadow-2xs"
                                     :class="{
                                         'bg-purple-100 text-purple-800': section.type === 'hero_slider',
                                         'bg-blue-100 text-blue-800': section.type === 'category_grid',
                                         'bg-emerald-100 text-emerald-800': section.type === 'product_carousel',
                                         'bg-amber-100 text-amber-800': section.type === 'image_banner',
                                         'bg-rose-100 text-rose-800': section.type === 'split_banner',
                                         'bg-gray-900 text-white': section.type === 'announcement_marquee',
                                         'bg-teal-100 text-teal-800': section.type === 'feature_highlights'
                                     }">
                                    <span x-text="section.type === 'hero_slider' ? '🌄' : (section.type === 'category_grid' ? '🗂️' : (section.type === 'product_carousel' ? '🛍️' : (section.type === 'image_banner' ? '🖼️' : (section.type === 'split_banner' ? '⚖️' : (section.type === 'announcement_marquee' ? '📢' : '✨')))))"></span>
                                </div>

                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <h4 class="text-xs font-black text-gray-900 truncate" x-text="section.type === 'hero_slider' ? 'Hero Slider' : (section.type === 'announcement_marquee' ? 'Announcement Marquee' : (section.title || section.type.toUpperCase()))"></h4>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 uppercase tracking-wider flex-shrink-0" x-text="section.type.replace('_', ' ')"></span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 truncate mt-0.5" x-text="section.type === 'hero_slider' ? ((section.items || []).length + ' slides configured') : (section.type === 'announcement_marquee' ? (section.title || 'Horizontal scrolling marquee') : (section.subtitle || ('Section #' + (idx + 1))))"></p>
                                </div>
                            </div>

                            <div class="flex items-center space-x-1.5 flex-shrink-0" @click.stop>
                                {{-- Active Toggle --}}
                                <button type="button" @click="section.is_active = !section.is_active"
                                        :class="section.is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-100 text-gray-400 hover:bg-gray-200'"
                                        class="px-2 py-1 rounded-lg text-[10px] font-bold transition uppercase tracking-wider"
                                        x-text="section.is_active ? 'Active' : 'Hidden'">
                                </button>

                                {{-- Reorder Up --}}
                                <button type="button" @click="moveUp(idx)" :disabled="idx === 0"
                                        class="p-1.5 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200/80 disabled:opacity-20 transition" title="Move Up">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                </button>
                                {{-- Reorder Down --}}
                                <button type="button" @click="moveDown(idx)" :disabled="idx === sections.length - 1"
                                        class="p-1.5 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200/80 disabled:opacity-20 transition" title="Move Down">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                {{-- Duplicate --}}
                                <button type="button" @click="duplicateSection(idx)"
                                        class="p-1.5 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200/80 transition" title="Duplicate">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                </button>
                                {{-- Delete --}}
                                <button type="button" @click="removeSection(idx)"
                                        class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 transition" title="Delete">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>

                        {{-- Section Detailed Editor Body --}}
                        <div x-show="activeSectionIdx === idx" class="p-6 space-y-6">

                            {{-- ── 1. Heading & Subtitle Block ── --}}
                            <div x-show="section.type !== 'hero_slider' && section.type !== 'announcement_marquee'" class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">
                                            Section Heading Title
                                        </label>
                                        <input type="text" x-model="section.title" 
                                               placeholder="e.g. Featured Collection, New Season"
                                               class="w-full px-4 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs hover:border-gray-400">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">
                                            Subtitle / Secondary Caption
                                        </label>
                                        <input type="text" x-model="section.subtitle" 
                                               placeholder="e.g. Handcrafted tailoring for evening wear"
                                               class="w-full px-4 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs hover:border-gray-400">
                                    </div>
                                </div>
                            </div>

                            {{-- ── 2. Studio Color Overrides Block ── --}}
                            <div class="bg-gray-50/80 rounded-2xl p-5 border border-gray-200/80 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm">🎨</span>
                                        <span class="text-xs font-black uppercase tracking-wider text-gray-800">Section Color & Background Studio</span>
                                    </div>
                                    <span class="text-[11px] text-gray-500">Overrides global theme for this section</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-1">
                                    {{-- Section Background Color --}}
                                    <div class="space-y-2">
                                        <label class="block text-xs font-bold text-gray-700">Section Background Color</label>
                                        
                                        <div class="flex items-center space-x-2.5">
                                            <div class="relative flex items-center">
                                                <input type="color" x-model="section.bg_color" 
                                                       class="w-10 h-10 rounded-xl border border-gray-300 cursor-pointer p-0.5 shadow-2xs">
                                            </div>
                                            <div class="relative flex-1">
                                                <input type="text" x-model="section.bg_color" 
                                                       class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-mono font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black focus:border-black uppercase">
                                            </div>
                                        </div>

                                        {{-- Quick Presets --}}
                                        <div class="flex items-center space-x-1.5 pt-1">
                                            <span class="text-[10px] text-gray-400 uppercase font-bold mr-1">Presets:</span>
                                            <template x-for="cp in colorPresets" :key="cp.hex">
                                                <button type="button" @click="section.bg_color = cp.hex"
                                                        :title="cp.name"
                                                        :style="'background-color: ' + cp.hex"
                                                        class="w-5 h-5 rounded-full border border-gray-300 hover:scale-110 transition shadow-2xs relative flex items-center justify-center">
                                                    <span x-show="section.bg_color === cp.hex" class="w-1.5 h-1.5 rounded-full" :class="cp.hex === '#000000' || cp.hex === '#0F1115' ? 'bg-white' : 'bg-black'"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Section Text / Title Color --}}
                                    <div class="space-y-2">
                                        <label class="block text-xs font-bold text-gray-700">Title & Content Text Color</label>
                                        
                                        <div class="flex items-center space-x-2.5">
                                            <div class="relative flex items-center">
                                                <input type="color" x-model="section.text_color" 
                                                       class="w-10 h-10 rounded-xl border border-gray-300 cursor-pointer p-0.5 shadow-2xs">
                                            </div>
                                            <div class="relative flex-1">
                                                <input type="text" x-model="section.text_color" 
                                                       class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-mono font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black focus:border-black uppercase">
                                            </div>
                                        </div>

                                        {{-- Quick Presets --}}
                                        <div class="flex items-center space-x-1.5 pt-1">
                                            <span class="text-[10px] text-gray-400 uppercase font-bold mr-1">Presets:</span>
                                            <template x-for="cp in colorPresets" :key="cp.hex">
                                                <button type="button" @click="section.text_color = cp.hex"
                                                        :title="cp.name"
                                                        :style="'background-color: ' + cp.hex"
                                                        class="w-5 h-5 rounded-full border border-gray-300 hover:scale-110 transition shadow-2xs relative flex items-center justify-center">
                                                    <span x-show="section.text_color === cp.hex" class="w-1.5 h-1.5 rounded-full" :class="cp.hex === '#000000' || cp.hex === '#0F1115' ? 'bg-white' : 'bg-black'"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ── 3. TYPE-SPECIFIC EDITORS ── --}}

                            {{-- ── 3.1 HERO SLIDER EDITOR ── --}}
                            <template x-if="section.type === 'hero_slider'">
                                <div class="space-y-4 pt-2 border-t border-gray-100">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="text-xs font-black uppercase tracking-wider text-gray-900">Hero Slides (<span x-text="(section.items || []).length"></span>)</h4>
                                            <p class="text-[11px] text-gray-500">Each slide rotates smoothly in the app header feed.</p>
                                        </div>
                                        <button type="button" @click="section.items.push({ title: 'NEW RUNWAY DROP', subtitle: 'Exclusive luxury capsule', button_text: 'EXPLORE COLLECTION', image_url: 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?q=80&w=1200', action_type: 'category', action_value: 'all' })"
                                                class="px-3 py-1.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-black transition flex items-center space-x-1.5 shadow-2xs">
                                            <span>+ Add Slide</span>
                                        </button>
                                    </div>

                                    <div class="space-y-4">
                                        <template x-for="(slide, sIdx) in (section.items || [])" :key="sIdx">
                                            <div class="border border-gray-200/90 rounded-2xl p-5 space-y-4 bg-gray-50/30">
                                                <div class="flex items-center justify-between pb-3 border-b border-gray-200/60">
                                                    <span class="text-xs font-black uppercase tracking-wider text-gray-700 flex items-center space-x-2">
                                                        <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] flex items-center justify-center font-mono" x-text="sIdx + 1"></span>
                                                        <span>Slide Details</span>
                                                    </span>
                                                    <button type="button" @click="section.items.splice(sIdx, 1)" 
                                                            class="text-red-500 hover:text-red-700 text-xs font-bold flex items-center space-x-1">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                        <span>Remove Slide</span>
                                                    </button>
                                                </div>

                                                {{-- Slide Title & Button Text --}}
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                    <div>
                                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">Slide Main Headline</label>
                                                        <input type="text" x-model="slide.title" 
                                                               placeholder="e.g. AUTUMN / WINTER 2026"
                                                               class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">CTA Button Text</label>
                                                        <input type="text" x-model="slide.button_text" 
                                                               placeholder="e.g. SHOP NOW"
                                                               class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs">
                                                    </div>
                                                </div>

                                                {{-- Subtitle --}}
                                                <div>
                                                    <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">Sub-caption</label>
                                                    <input type="text" x-model="slide.subtitle" 
                                                           placeholder="e.g. High-couture capsule collection"
                                                           class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs">
                                                </div>

                                                {{-- Image Uploader Block --}}
                                                <div class="space-y-2">
                                                    <label class="block text-xs font-bold text-gray-800 tracking-wide">Slide Banner Image</label>
                                                    <div class="bg-white rounded-xl border border-gray-200/90 p-3.5 flex flex-col sm:flex-row items-center gap-4">
                                                        <template x-if="slide.image_url">
                                                            <div class="relative w-28 h-20 rounded-xl overflow-hidden border border-gray-200 flex-shrink-0 bg-gray-100">
                                                                <img :src="slide.image_url" class="w-full h-full object-cover">
                                                                <button type="button" @click="slide.image_url = ''" 
                                                                        class="absolute top-1 right-1 w-5 h-5 rounded-full bg-black/80 text-white flex items-center justify-center text-xs font-bold hover:bg-red-600 transition">✕</button>
                                                            </div>
                                                        </template>
                                                        <template x-if="!slide.image_url">
                                                            <div class="w-28 h-20 rounded-xl border-2 border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400 text-xs flex-shrink-0 bg-gray-50">
                                                                <svg class="w-6 h-6 mb-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                                <span>No Image</span>
                                                            </div>
                                                        </template>

                                                        <div class="flex-1 space-y-2 w-full">
                                                            <div class="flex items-center space-x-2">
                                                                <input type="text" x-model="slide.image_url" 
                                                                       placeholder="https://... image URL" 
                                                                       class="flex-1 px-3.5 py-2 bg-white rounded-xl border border-gray-300 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                                
                                                                <label class="px-3.5 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-black transition cursor-pointer flex items-center space-x-1.5 flex-shrink-0 shadow-2xs">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                                    <span>Upload</span>
                                                                    <input type="file" accept="image/*" class="hidden" @change="uploadImageFile($event, (url) => { slide.image_url = url; })">
                                                                </label>
                                                            </div>
                                                            <p class="text-[11px] text-gray-400">Supported: WebP, JPEG, PNG up to 10MB. Recommended resolution: 1200x800px.</p>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Target Action Picker --}}
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                    <div>
                                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">Action Type</label>
                                                        <select x-model="slide.action_type" 
                                                                class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                            <option value="category">Category / Collection</option>
                                                            <option value="product">Specific Product</option>
                                                            <option value="custom">Custom Link / Deep Link</option>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">Target Destination</label>
                                                        <template x-if="slide.action_type === 'category'">
                                                            <select x-model="slide.action_value" 
                                                                    class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                                <option value="all">All Categories</option>
                                                                <template x-for="cat in categories" :key="cat.slug">
                                                                    <option :value="cat.slug" x-text="cat.name"></option>
                                                                </template>
                                                            </select>
                                                        </template>
                                                        <template x-if="slide.action_type === 'product'">
                                                            <select x-model="slide.action_value" 
                                                                    class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                                <template x-for="prod in products" :key="prod.slug">
                                                                    <option :value="prod.slug" x-text="prod.name"></option>
                                                                </template>
                                                            </select>
                                                        </template>
                                                        <template x-if="slide.action_type === 'custom'">
                                                            <input type="text" x-model="slide.action_value" 
                                                                   placeholder="/category/men or /product/silk-shirt"
                                                                   class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-mono font-medium text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                        </template>
                                                    </div>
                                                </div>

                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- ── 3.2 IMAGE BANNER EDITOR ── --}}
                            <template x-if="section.type === 'image_banner'">
                                <div class="space-y-4 pt-2 border-t border-gray-100">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">CTA Button Text</label>
                                            <input type="text" x-model="section.button_text" 
                                                   placeholder="e.g. SHOP NOW"
                                                   class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">Target Destination Link</label>
                                            <input type="text" x-model="section.action_value" 
                                                   placeholder="/category/women or /product/slug"
                                                   class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-mono text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                        </div>
                                    </div>

                                    {{-- Banner Image Uploader --}}
                                    <div class="space-y-2">
                                        <label class="block text-xs font-bold text-gray-800 tracking-wide">Banner Background Image</label>
                                        <div class="bg-gray-50/50 rounded-2xl border border-gray-200/90 p-4 flex flex-col sm:flex-row items-center gap-4">
                                            <template x-if="section.image_url">
                                                <div class="relative w-36 h-24 rounded-xl overflow-hidden border border-gray-200 flex-shrink-0 bg-gray-100 shadow-2xs">
                                                    <img :src="section.image_url" class="w-full h-full object-cover">
                                                    <button type="button" @click="section.image_url = ''" 
                                                            class="absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-black/80 text-white flex items-center justify-center text-xs font-bold hover:bg-red-600 transition">✕</button>
                                                </div>
                                            </template>
                                            <template x-if="!section.image_url">
                                                <div class="w-36 h-24 rounded-xl border-2 border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400 text-xs flex-shrink-0 bg-white">
                                                    <svg class="w-7 h-7 mb-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                    <span>No Image</span>
                                                </div>
                                            </template>

                                            <div class="flex-1 space-y-2 w-full">
                                                <div class="flex items-center space-x-2">
                                                    <input type="text" x-model="section.image_url" 
                                                           placeholder="Image URL or upload from device" 
                                                           class="flex-1 px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                    
                                                    <label class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-black transition cursor-pointer flex items-center space-x-1.5 flex-shrink-0 shadow-2xs">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                        <span>Upload Image</span>
                                                        <input type="file" accept="image/*" class="hidden" @change="uploadImageFile($event, (url) => { section.image_url = url; })">
                                                    </label>
                                                </div>
                                                <p class="text-[11px] text-gray-500">Editorial banner recommended size: 1200x600px. High-DPI optimized.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ── 3.3 SPLIT DUO BANNER EDITOR ── --}}
                            <template x-if="section.type === 'split_banner'">
                                <div class="space-y-4 pt-2 border-t border-gray-100">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <template x-for="(card, cIdx) in (section.items || [])" :key="cIdx">
                                            <div class="border border-gray-200/90 rounded-2xl p-4 space-y-3 bg-gray-50/40">
                                                <div class="flex items-center justify-between pb-2 border-b border-gray-200/60">
                                                    <span class="text-xs font-black uppercase text-gray-700" x-text="'Card ' + (cIdx === 0 ? 'Left' : 'Right')"></span>
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-200 text-gray-700 uppercase" x-text="cIdx === 0 ? '50% Col' : '50% Col'"></span>
                                                </div>

                                                <div>
                                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Headline</label>
                                                    <input type="text" x-model="card.title" placeholder="e.g. MEN COUTURE" 
                                                           class="w-full px-3 py-2 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                </div>

                                                <div>
                                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Subtext</label>
                                                    <input type="text" x-model="card.subtitle" placeholder="e.g. Tailored Silks" 
                                                           class="w-full px-3 py-2 bg-white rounded-xl border border-gray-300 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                </div>

                                                <div>
                                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Category Slug Link</label>
                                                    <select x-model="card.action_value" 
                                                            class="w-full px-3 py-2 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                        <template x-for="cat in categories" :key="cat.slug">
                                                            <option :value="cat.slug" x-text="cat.name"></option>
                                                        </template>
                                                    </select>
                                                </div>

                                                {{-- Card Image --}}
                                                <div class="pt-1">
                                                    <template x-if="card.image_url">
                                                        <div class="relative w-full h-24 rounded-xl overflow-hidden border border-gray-200 mb-2">
                                                            <img :src="card.image_url" class="w-full h-full object-cover">
                                                        </div>
                                                    </template>
                                                    <label class="w-full py-2 px-3 rounded-xl bg-white border border-gray-300 hover:border-black text-gray-800 text-xs font-bold transition cursor-pointer flex items-center justify-center space-x-1.5 shadow-2xs">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                        <span>Upload Card Image</span>
                                                        <input type="file" accept="image/*" class="hidden" @change="uploadImageFile($event, (url) => { card.image_url = url; })">
                                                    </label>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- ── 3.4 ANNOUNCEMENT MARQUEE EDITOR ── --}}
                            <template x-if="section.type === 'announcement_marquee'">
                                <div class="space-y-3 pt-2 border-t border-gray-100">
                                    <label class="block text-xs font-bold text-gray-800 tracking-wide">
                                        Ticker Announcement Text Message
                                    </label>
                                    <textarea x-model="section.title" rows="2" 
                                              placeholder="e.g. FLASH SALE: 20% OFF ALL SILK CAPSULES • USE CODE: VYORA20 • FREE SHIPPING OVER ₹5,000"
                                              class="w-full px-4 py-3 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 placeholder:text-gray-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-black focus:border-black transition shadow-2xs"></textarea>
                                    <p class="text-[11px] text-gray-500">This ticker scrolls continuously across the screen in the mobile app.</p>
                                </div>
                            </template>

                            {{-- ── 3.5 CATEGORY GRID EDITOR ── --}}
                            <template x-if="section.type === 'category_grid'">
                                <div class="space-y-5 pt-2 border-t border-gray-100">

                                    {{-- Layout Mode Switcher --}}
                                    <div>
                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-2">Display Layout Style</label>
                                        <div class="grid grid-cols-2 gap-3">
                                            <button type="button" @click="section.layout = 'horizontal'"
                                                    :class="(!section.layout || section.layout === 'horizontal') ? 'bg-gray-900 text-white border-black shadow-xs' : 'bg-white text-gray-700 border-gray-300 hover:border-gray-400'"
                                                    class="p-3 rounded-2xl border text-left transition flex items-center space-x-3">
                                                <div class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-sm"
                                                     :class="(!section.layout || section.layout === 'horizontal') ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-800'">
                                                    ↔
                                                </div>
                                                <div>
                                                    <div class="text-xs font-black">Horizontal Scroll</div>
                                                    <div class="text-[11px] opacity-75">Single continuous swipeable row</div>
                                                </div>
                                            </button>

                                            <button type="button" @click="section.layout = 'grid'"
                                                    :class="(section.layout === 'grid') ? 'bg-gray-900 text-white border-black shadow-xs' : 'bg-white text-gray-700 border-gray-300 hover:border-gray-400'"
                                                    class="p-3 rounded-2xl border text-left transition flex items-center space-x-3">
                                                <div class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-sm"
                                                     :class="(section.layout === 'grid') ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-800'">
                                                    ⊞
                                                </div>
                                                <div>
                                                    <div class="text-xs font-black">Multi-Line Grid</div>
                                                    <div class="text-[11px] opacity-75">Multi-row grid (4 columns)</div>
                                                </div>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Category Selection & Ordering Header --}}
                                    <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80 space-y-4">
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                            <div>
                                                <h4 class="text-xs font-black uppercase text-gray-900 tracking-wider">
                                                    Categories Listed in Guide (<span x-text="(section.items || []).length"></span>)
                                                </h4>
                                                <p class="text-[11px] text-gray-500 mt-0.5">Select and reorder which categories appear on the app home screen.</p>
                                            </div>

                                            <div class="flex items-center space-x-2">
                                                <button type="button" @click="addAllCategoriesToGuide(section)"
                                                        class="px-2.5 py-1.5 rounded-xl bg-white border border-gray-300 hover:border-black text-[11px] font-bold text-gray-700 hover:text-black transition shadow-2xs">
                                                    + Add All Categories
                                                </button>
                                                <button type="button" @click="section.items = []" x-show="(section.items || []).length > 0"
                                                        class="px-2.5 py-1.5 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 text-[11px] font-bold transition">
                                                    Clear All
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Category Picker Dropdown --}}
                                        <div class="flex items-center space-x-2">
                                            <select x-model="selectedCategoryToAdd"
                                                    class="flex-1 px-3.5 py-2.5 bg-white rounded-xl border border-gray-300 text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black">
                                                <option value="">Select a store category to add...</option>
                                                <template x-for="cat in categories" :key="cat.slug">
                                                    <option :value="cat.slug" x-text="cat.name + ' (' + cat.slug + ')'"></option>
                                                </template>
                                            </select>
                                            <button type="button" @click="addCategoryToGuide(section)" :disabled="!selectedCategoryToAdd"
                                                    class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold hover:bg-black disabled:opacity-40 transition flex-shrink-0 shadow-2xs">
                                                + Add to Guide
                                            </button>
                                        </div>

                                        {{-- List of Ordered Categories --}}
                                        <template x-if="section.items && section.items.length > 0">
                                            <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                                                <template x-for="(catItem, cIdx) in section.items" :key="catItem.slug || cIdx">
                                                    <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200/90 shadow-2xs">
                                                        <div class="flex items-center space-x-3 min-w-0">
                                                            <span class="text-xs font-mono font-bold text-gray-400 w-5 text-center" x-text="cIdx + 1"></span>
                                                            <div class="w-9 h-9 rounded-full bg-gray-100 border border-gray-200 overflow-hidden flex items-center justify-center flex-shrink-0">
                                                                <template x-if="catItem.image_url">
                                                                    <img :src="catItem.image_url" class="w-full h-full object-cover">
                                                                </template>
                                                                <template x-if="!catItem.image_url">
                                                                    <span class="text-xs font-bold text-gray-600" x-text="catItem.name.substring(0, 1)"></span>
                                                                </template>
                                                            </div>
                                                            <div class="min-w-0">
                                                                <div class="text-xs font-black text-gray-900 truncate" x-text="catItem.name"></div>
                                                                <div class="text-[10px] text-gray-400 font-mono truncate" x-text="'/category/' + catItem.slug"></div>
                                                            </div>
                                                        </div>

                                                        <div class="flex items-center space-x-1.5 flex-shrink-0">
                                                            {{-- Move Up --}}
                                                            <button type="button" @click="moveCategoryUp(section, cIdx)" :disabled="cIdx === 0"
                                                                    class="p-1 rounded-lg text-gray-500 hover:text-black hover:bg-gray-100 disabled:opacity-20 transition" title="Move Up">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                                            </button>
                                                            {{-- Move Down --}}
                                                            <button type="button" @click="moveCategoryDown(section, cIdx)" :disabled="cIdx === section.items.length - 1"
                                                                    class="p-1 rounded-lg text-gray-500 hover:text-black hover:bg-gray-100 disabled:opacity-20 transition" title="Move Down">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                                            </button>
                                                            {{-- Remove --}}
                                                            <button type="button" @click="removeCategoryFromGuide(section, cIdx)"
                                                                    class="p-1 rounded-lg text-red-500 hover:bg-red-50 transition" title="Remove">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                        <template x-if="!section.items || section.items.length === 0">
                                            <div class="text-center py-4 bg-white rounded-xl border border-dashed border-gray-300 text-xs text-gray-500">
                                                <p class="font-bold text-gray-700">No categories selected.</p>
                                                <p class="text-[11px] text-gray-400 mt-0.5">The app will automatically fall back to all catalog categories, or click "+ Add All Categories" to customize ordering.</p>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>

                            {{-- ── 3.6 PRODUCT CAROUSEL EDITOR ── --}}
                            <template x-if="section.type === 'product_carousel'">
                                <div class="space-y-4 pt-2 border-t border-gray-100">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-800 tracking-wide mb-1.5">
                                            Product Stream Query
                                        </label>
                                        <select x-model="section.action_type" 
                                                class="w-full px-4 py-2.5 bg-white rounded-xl border border-gray-300 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-black cursor-pointer shadow-2xs">
                                            <option value="featured">✨ Featured Products Collection</option>
                                            <option value="new_arrivals">🔥 New Season Arrivals</option>
                                            <option value="top_sellers">👑 Best Sellers & Trending</option>
                                        </select>
                                        <p class="text-[11px] text-gray-500 mt-1.5">Automatically pulls active catalog items matching this filter into an interactive horizontal scroll.</p>
                                    </div>
                                </div>
                            </template>

                            {{-- ── 3.7 FEATURE HIGHLIGHTS EDITOR ── --}}
                            <template x-if="section.type === 'feature_highlights'">
                                <div class="space-y-3 pt-2 border-t border-gray-100">
                                    <label class="block text-xs font-bold text-gray-800 tracking-wide">Highlight Points</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <template x-for="(feat, fIdx) in (section.items || [])" :key="fIdx">
                                            <div class="border border-gray-200/90 rounded-2xl p-3.5 space-y-2 bg-gray-50/40">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[10px] font-black uppercase text-gray-600" x-text="'Badge #' + (fIdx + 1)"></span>
                                                    <select x-model="feat.icon" class="text-xs border-0 bg-transparent font-bold">
                                                        <option value="diamond">💎 Diamond</option>
                                                        <option value="local_shipping">🚚 Shipping</option>
                                                        <option value="support_agent">🎧 Concierge</option>
                                                        <option value="shield">🛡️ Shield</option>
                                                    </select>
                                                </div>
                                                <input type="text" x-model="feat.title" placeholder="Title" class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-gray-300 text-xs font-bold text-gray-900">
                                                <input type="text" x-model="feat.subtitle" placeholder="Subtitle" class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-gray-300 text-xs text-gray-900">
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

        {{-- ── Right: Live Phone Simulator (5 Cols) ── --}}
        <div class="lg:col-span-5 sticky top-6">
            <div class="bg-gray-950 rounded-[46px] p-4 shadow-2xl border-4 border-gray-800 max-w-[340px] mx-auto text-black">
                
                {{-- Dynamic Island Pill --}}
                <div class="w-24 h-4 bg-black rounded-full mx-auto mb-3 flex items-center justify-center">
                    <div class="w-2.5 h-2.5 rounded-full bg-gray-900 mr-2"></div>
                    <div class="w-2 h-2 rounded-full bg-blue-900/60"></div>
                </div>

                {{-- Phone Screen Frame --}}
                <div class="bg-[#FAF9F6] rounded-[34px] overflow-hidden flex flex-col h-[640px] shadow-inner border border-gray-300/80">
                    
                    {{-- Status Bar --}}
                    <div class="px-6 pt-2 pb-1 flex justify-between items-center text-[11px] font-bold text-gray-800">
                        <span>9:41</span>
                        <div class="flex items-center space-x-1.5 text-xs">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3c-4.97 0-9 4.03-9 9 0 2.12.74 4.07 1.97 5.61L4.35 19.4c-.39.39-.39 1.02 0 1.41.39.39 1.02.39 1.41 0l1.9-1.9C9.28 19.57 10.59 20 12 20c4.97 0 9-4.03 9-9s-4.03-9-9-9z"/></svg>
                            <span>5G</span>
                            <div class="w-4 h-2 rounded-sm border border-black flex items-center p-0.5"><div class="w-full h-full bg-black rounded-xs"></div></div>
                        </div>
                    </div>

                    {{-- Live App Header (Navbar) --}}
                    <div class="px-4 py-2.5 flex items-center justify-between border-b border-gray-200/80 bg-white">
                        <template x-if="headerConfig.logo_alignment === 'center'">
                            <div class="flex items-center justify-between w-full">
                                <div class="w-7 h-7"></div>
                                <div class="flex-1 flex justify-center">
                                    @if(!empty($mainLogoUrl))
                                        <img src="{{ $mainLogoUrl }}" alt="Main Logo" class="h-6 max-w-[110px] object-contain">
                                    @else
                                        <span class="text-xs font-black tracking-widest uppercase font-serif">VYORA</span>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="headerConfig.logo_alignment !== 'center'">
                            <div class="flex items-center justify-between w-full">
                                <div>
                                    @if(!empty($mainLogoUrl))
                                        <img src="{{ $mainLogoUrl }}" alt="Main Logo" class="h-6 max-w-[110px] object-contain">
                                    @else
                                        <span class="text-xs font-black tracking-widest uppercase font-serif">VYORA</span>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1.5">
                                    <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Scrollable Live Feed Container --}}
                    <div class="flex-1 overflow-y-auto space-y-4 pb-12">
                        
                        <template x-for="(sec, sIdx) in sections" :key="sec.id || sIdx">
                            <div x-show="sec.is_active" :style="'background-color: ' + (sec.bg_color || '#FFFFFF') + '; color: ' + (sec.text_color || '#14171A')">

                                {{-- Hero Slider Preview --}}
                                <template x-if="sec.type === 'hero_slider'">
                                    <div class="relative h-48 bg-gray-200 overflow-hidden">
                                        <template x-if="sec.items && sec.items[0]">
                                            <div class="w-full h-full relative">
                                                <img :src="sec.items[0].image_url" class="w-full h-full object-cover">
                                                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/35 to-transparent p-4 flex flex-col justify-end text-white">
                                                    <span class="text-[9px] uppercase font-bold tracking-widest text-[#C5A880]">COLLECTION</span>
                                                    <h4 class="text-xs font-black tracking-tight mt-0.5" x-text="sec.items[0].title"></h4>
                                                    <p class="text-[10px] text-gray-300 line-clamp-1 mt-0.5" x-text="sec.items[0].subtitle"></p>
                                                    <button type="button" class="mt-2.5 px-3 py-1.5 rounded-full bg-white text-black text-[9px] font-bold uppercase w-max flex items-center space-x-1 shadow-sm">
                                                        <span x-text="sec.items[0].button_text || 'EXPLORE'"></span>
                                                        <span>›</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Announcement Marquee Preview --}}
                                <template x-if="sec.type === 'announcement_marquee'">
                                    <div class="py-2.5 px-3 text-[10px] font-black uppercase tracking-wider text-center overflow-hidden whitespace-nowrap"
                                         :style="'background-color: ' + (sec.bg_color || '#000000') + '; color: ' + (sec.text_color || '#FFFFFF')"
                                         x-text="sec.title || 'EXCLUSIVE LUXURY CAPSULE • COMPLIMENTARY EXPRESS DELIVERY'">
                                    </div>
                                </template>

                                {{-- Category Grid Preview --}}
                                <template x-if="sec.type === 'category_grid'">
                                    <div class="p-3.5 space-y-2.5">
                                        <div class="flex justify-between items-center" x-show="sec.title">
                                            <span class="text-[11px] font-black uppercase tracking-wider" x-text="sec.title || 'Curated Collections'"></span>
                                            <span class="text-[9px] text-gray-400 font-bold">View All</span>
                                        </div>
                                        <div :class="(sec.layout === 'grid') ? 'grid grid-cols-4 gap-2 text-center' : 'flex space-x-3 overflow-x-auto no-scrollbar py-1'">
                                            <template x-for="c in ((sec.items && sec.items.length) ? sec.items : categories)" :key="c.slug || c.id">
                                                <div :class="(sec.layout === 'grid') ? 'space-y-1' : 'flex-shrink-0 w-14 text-center space-y-1'">
                                                    <div class="w-11 h-11 rounded-full mx-auto bg-gray-200 overflow-hidden flex items-center justify-center shadow-2xs border border-gray-100">
                                                        <template x-if="c.image_url">
                                                            <img :src="c.image_url" class="w-full h-full object-cover">
                                                        </template>
                                                        <template x-if="!c.image_url">
                                                            <span class="text-[10px] font-black text-gray-700" x-text="c.name.substring(0, 1)"></span>
                                                        </template>
                                                    </div>
                                                    <span class="text-[9px] font-bold block truncate" x-text="c.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- Image Banner Preview --}}
                                <template x-if="sec.type === 'image_banner'">
                                    <div class="p-3.5">
                                        <div class="rounded-2xl overflow-hidden relative shadow-xs h-36 bg-gray-200">
                                            <template x-if="sec.image_url">
                                                <img :src="sec.image_url" class="w-full h-full object-cover">
                                            </template>
                                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent p-3.5 flex flex-col justify-end text-white">
                                                <h4 class="text-xs font-black tracking-tight" x-text="sec.title"></h4>
                                                <p class="text-[9px] text-gray-300 mt-0.5 line-clamp-1" x-text="sec.subtitle"></p>
                                                <button type="button" class="mt-2.5 px-3 py-1.5 rounded-lg bg-white text-black text-[9px] font-bold uppercase w-max" x-text="sec.button_text || 'SHOP NOW'"></button>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- Split Banner Preview --}}
                                <template x-if="sec.type === 'split_banner'">
                                    <div class="p-3.5 space-y-2">
                                        <span class="text-[11px] font-black uppercase tracking-wider block" x-text="sec.title || 'Spotlight Duos'"></span>
                                        <div class="grid grid-cols-2 gap-2">
                                            <template x-for="(card, cIdx) in (sec.items || [])" :key="cIdx">
                                                <div class="rounded-xl overflow-hidden relative h-32 bg-gray-200 shadow-2xs">
                                                    <template x-if="card.image_url">
                                                        <img :src="card.image_url" class="w-full h-full object-cover">
                                                    </template>
                                                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 to-transparent p-2.5 flex flex-col justify-end text-white">
                                                        <span class="text-[10px] font-black tracking-tight block" x-text="card.title"></span>
                                                        <span class="text-[8px] text-gray-300 block truncate" x-text="card.subtitle"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- Product Carousel Preview --}}
                                <template x-if="sec.type === 'product_carousel'">
                                    <div class="p-3.5 space-y-2.5">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[11px] font-black uppercase tracking-wider" x-text="sec.title || 'Featured Pieces'"></span>
                                            <span class="text-[9px] text-gray-400 font-bold">See All</span>
                                        </div>
                                        <div class="flex space-x-2.5 overflow-x-hidden">
                                            <template x-for="p in products.slice(0, 3)" :key="p.id">
                                                <div class="w-28 flex-shrink-0 bg-white rounded-xl border border-gray-200 overflow-hidden shadow-2xs">
                                                    <div class="h-28 bg-gray-100">
                                                        <template x-if="p.featured_image">
                                                            <img :src="p.featured_image" class="w-full h-full object-cover">
                                                        </template>
                                                    </div>
                                                    <div class="p-2">
                                                        <span class="text-[9px] font-bold block truncate" x-text="p.name"></span>
                                                        <span class="text-[10px] font-black text-black" x-text="'₹' + (p.base_price || '2,499')"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- Feature Highlights Preview --}}
                                <template x-if="sec.type === 'feature_highlights'">
                                    <div class="p-3 grid grid-cols-3 gap-1.5 text-center">
                                        <template x-for="(feat, fIdx) in (sec.items || [])" :key="fIdx">
                                            <div class="p-2.5 rounded-xl bg-white border border-gray-200/70 shadow-2xs">
                                                <span class="text-sm">💎</span>
                                                <span class="text-[8px] font-bold block mt-1 truncate" x-text="feat.title"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                            </div>
                        </template>

                    </div>

                    {{-- Mock Bottom Navigation Bar --}}
                    <div class="border-t border-gray-200/80 bg-white px-5 py-2.5 flex justify-between items-center text-gray-400">
                        <div class="flex flex-col items-center text-black">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                            <span class="text-[8px] font-bold mt-0.5">Home</span>
                        </div>
                        <div class="flex flex-col items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                            <span class="text-[8px] font-bold mt-0.5">Explore</span>
                        </div>
                        <div class="flex flex-col items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            <span class="text-[8px] font-bold mt-0.5">Bag</span>
                        </div>
                        <div class="flex flex-col items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            <span class="text-[8px] font-bold mt-0.5">Account</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- ── Add Section Modal ── --}}
    <div x-show="showAddModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
         style="display: none;">
        
        <div class="bg-white rounded-3xl border border-gray-200 max-w-xl w-full p-6 shadow-2xl space-y-5"
             @click.away="showAddModal = false">
            
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div>
                    <h3 class="text-base font-black text-gray-900">Add Section to Mobile Home Feed</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Choose an editorial component to insert into your app's home feed.</p>
                </div>
                <button type="button" @click="showAddModal = false" class="text-gray-400 hover:text-gray-600 text-lg font-bold">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[60vh] overflow-y-auto p-1">
                {{-- Hero Slider --}}
                <div @click="addSection('hero_slider')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">🌄</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Hero Slider / Carousel</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Full-width rotating banners with image upload, title, subtitle & CTA button.</p>
                    </div>
                </div>

                {{-- Curated Categories --}}
                <div @click="addSection('category_grid')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">🗂️</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Curated Categories</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Circular avatar grid for quick collection discovery.</p>
                    </div>
                </div>

                {{-- Product Carousel --}}
                <div @click="addSection('product_carousel')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">🛍️</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Product Carousel</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Horizontal swipeable product catalog (New Arrivals, Top Sellers).</p>
                    </div>
                </div>

                {{-- Full-Width Banner --}}
                <div @click="addSection('image_banner')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">🖼️</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Editorial Image Banner</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Large promo banner with image upload, headline, and link.</p>
                    </div>
                </div>

                {{-- Split Banner --}}
                <div @click="addSection('split_banner')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">⚖️</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Split Duo Banner</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Two side-by-side promotional cards (e.g. Men & Women collections).</p>
                    </div>
                </div>

                {{-- Announcement Marquee --}}
                <div @click="addSection('announcement_marquee')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">📢</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Announcement Ticker</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Urgency bar or shipping notice with custom background color.</p>
                    </div>
                </div>

                {{-- Feature Highlights --}}
                <div @click="addSection('feature_highlights')" class="p-4 rounded-2xl border border-gray-200 hover:border-black hover:bg-gray-50/80 cursor-pointer transition flex items-start space-x-3.5 group">
                    <span class="text-2xl">✨</span>
                    <div>
                        <h4 class="text-xs font-black text-gray-900 group-hover:text-black">Trust Badges & Highlights</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Luxury packaging, express shipping, and customer guarantees.</p>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-100">Cancel</button>
            </div>
        </div>
    </div>

</div>
@endsection
