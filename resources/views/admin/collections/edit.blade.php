@extends('layouts.admin')

@section('header', 'Edit Collection')

@section('content')
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<div class="w-full space-y-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Edit Collection: {{ $collection->name }}</h1>
            <a href="{{ route('admin.collections.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">Cancel</a>
        </div>

        <form id="edit-collection-form" action="{{ route('admin.collections.update', $collection) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-8" onsubmit="const btn = document.getElementById('save-collection-btn'); if (btn) { btn.disabled = true; btn.querySelector('.btn-spinner')?.classList.remove('hidden'); const lbl = btn.querySelector('.btn-label'); if (lbl) lbl.textContent = 'Saving...'; }">
            @csrf @method('PUT')

            <div class="flex flex-col gap-6">
                <!-- Info -->
                <div class="space-y-4">
                    <h3 class="font-bold text-gray-900 border-b pb-2">General Information</h3>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Collection Name</label>
                        <input type="text" name="name" value="{{ old('name', $collection->name) }}" required class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">URL Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $collection->slug) }}" required class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                        <div id="description-editor" class="w-full border border-gray-300 rounded-lg bg-white" style="height: 200px;">
                            {!! old('description', $collection->description) !!}
                        </div>
                        <textarea name="description" class="hidden">{{ old('description', $collection->description) }}</textarea>
                    </div>
                </div>

                <!-- Products & Visibility -->
                <div class="space-y-6">
                    <div>
                        
                <!-- Collection Banner Image -->
                <div class="w-full mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Collection Banner Image (Optional)</label>
                    <div class="mb-3">
                        <img id="banner-image-preview" src="{{ $collection->banner_image_url ?? '' }}" class="w-64 h-32 object-cover rounded-lg border border-gray-200 {{ $collection->banner_image ? '' : 'hidden' }}">
                        @if($collection->banner_image)
                        <label class="inline-flex items-center mt-2 text-sm text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_banner_image" value="1" class="rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500 mr-2">
                            Remove banner
                        </label>
                        @endif
                    </div>
                    <input type="file" id="banner-image-input" name="banner_image" accept="image/*"
                        class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100 cursor-pointer">
                    <p class="text-xs text-gray-500 mt-1">Background banner for the frontend page header.</p>
                </div>

<h3 class="font-bold text-gray-900 border-b pb-2 mb-4">Storefront Visibility</h3>
                        <label class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $collection->is_active) ? 'checked' : '' }} class="h-4 w-4 border-gray-300 rounded text-black focus:ring-black">
                            <span class="text-sm font-bold text-gray-900">Show in Storefront</span>
                        </label>
                    </div>

                    <div>
                        <h3 class="font-bold text-gray-900 border-b pb-2 mb-4">Product Selection</h3>
                        <div class="relative mb-4">
                            <input type="text" id="product-search" placeholder="Search products..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-black focus:border-black">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <div id="search-results" class="absolute z-10 w-full bg-white border border-gray-200 rounded-lg mt-1 shadow-lg max-h-60 overflow-y-auto hidden"></div>
                        </div>

                        <div id="selected-products" class="space-y-2 max-h-80 overflow-y-auto p-1">
                            @foreach($collection->products as $product)
                                <div class="flex items-center justify-between p-3 bg-white border border-gray-100 rounded-lg shadow-sm" data-id="{{ $product->id }}">
                                    <div class="flex items-center gap-3">
                                        <input type="hidden" name="products[]" value="{{ $product->id }}">
                                        <div class="w-10 h-10 bg-gray-50 rounded overflow-hidden">
                                            @if($product->image_url)
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            @endif
                                        </div>
                                        <span class="text-sm font-medium text-gray-900">{{ $product->name }}</span>
                                    </div>
                                    <button type="button" onclick="this.closest('div').remove()" class="text-red-400 hover:text-red-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social SEO Section -->
            <div class="pt-6 border-t border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Social SEO Metadata (OG & Twitter)</h3>
                <div class="flex flex-col gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Social Title</label>
                        <input type="text" name="social_title" value="{{ old('social_title', $collection->social_title) }}" placeholder="e.g. Shop the Winter Collection"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <p class="text-xs text-gray-500 mt-1">Leave blank to use the default collection name.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Social Image</label>
                        @if($collection->social_image)
                            <div class="mb-3">
                                <img src="/{{ $collection->social_image }}" alt="Social Image" class="w-32 h-auto rounded border border-gray-200">
                                <label class="inline-flex items-center mt-2 text-sm text-red-600 cursor-pointer">
                                    <input type="checkbox" name="remove_social_image" value="1" class="rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500 mr-2">
                                    Remove social image
                                </label>
                            </div>
                        @endif
                        <input type="file" name="social_image" accept="image/*"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100">
                        <p class="text-xs text-gray-500 mt-1">Recommended size: 1200x630 pixels (for OG/Twitter cards).</p>
                    </div>

                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Meta Description</label>
                        <textarea name="social_description" rows="3" placeholder="Brief description for search engines and social shares..."
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">{{ old('social_description', old('meta_description', $collection->social_description)) }}</textarea>
                    </div>

                    <!-- Meta Keywords -->
                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Meta Keywords</label>
                        <input type="text" name="meta_keywords" placeholder="Keywords for SEO, comma separated..." value="{{ old('meta_keywords', $collection->meta_keywords) }}"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>

                    <!-- AEO Use Case -->
                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">AEO Use Case</label>
                        <input type="text" name="aeo_use_case" placeholder="Use Case (e.g., Summer Collection)" value="{{ old('aeo_use_case', $collection->aeo_use_case) }}"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>
                </div>
            </div>

            @include('admin.partials.faqs-editor', ['model' => $collection])
            <div class="pt-6 border-t border-gray-100 flex justify-end">
                <button id="save-collection-btn" type="submit" class="bg-gray-900 text-white px-8 py-2.5 rounded-lg text-sm font-bold hover:bg-black transition-colors inline-flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg class="btn-spinner hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span class="btn-label">Save Collection</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bannerInput = document.getElementById('banner-image-input');
        const bannerPreview = document.getElementById('banner-image-preview');
        if (bannerInput && bannerPreview) {
            bannerInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    bannerPreview.src = URL.createObjectURL(file);
                    bannerPreview.classList.remove('hidden');
                }
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('product-search');
        const resultsContainer = document.getElementById('search-results');
        const selectedContainer = document.getElementById('selected-products');
        let timer;

        searchInput.addEventListener('input', function() {
            clearTimeout(timer);
            const query = this.value;
            if (query.length < 2) { resultsContainer.classList.add('hidden'); return; }

            timer = setTimeout(() => {
                fetch(`{{ route('admin.products.search') }}?query=${encodeURIComponent(query)}`)
                    .then(r => r.json()).then(products => {
                        resultsContainer.innerHTML = '';
                        if (products.length > 0) {
                            products.forEach(p => {
                                if (selectedContainer.querySelector(`[data-id="${p.id}"]`)) return;
                                const div = document.createElement('div');
                                div.className = 'p-3 hover:bg-gray-50 cursor-pointer text-sm font-medium flex items-center gap-3';
                                div.innerHTML = `<div class="w-8 h-8 bg-gray-100 rounded overflow-hidden">${p.image_url ? `<img src="${p.image_url}" class="w-full h-full object-cover">` : ''}</div><span>${p.name}</span>`;
                                div.onclick = () => {
                                    const row = document.createElement('div');
                                    row.className = 'flex items-center justify-between p-3 bg-white border border-gray-100 rounded-lg shadow-sm';
                                    row.dataset.id = p.id;
                                    row.innerHTML = `<div class="flex items-center gap-3"><input type="hidden" name="products[]" value="${p.id}"><div class="w-10 h-10 bg-gray-50 rounded overflow-hidden">${p.image_url ? `<img src="${p.image_url}" class="w-full h-full object-cover">` : ''}</div><span class="text-sm font-medium text-gray-900">${p.name}</span></div><button type="button" onclick="this.closest('div').remove()" class="text-red-400 hover:text-red-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>`;
                                    selectedContainer.appendChild(row);
                                    searchInput.value = '';
                                    resultsContainer.classList.add('hidden');
                                };
                                resultsContainer.appendChild(div);
                            });
                            resultsContainer.classList.remove('hidden');
                        } else { resultsContainer.classList.add('hidden'); }
                    });
            }, 300);
        });

        document.addEventListener('click', e => { if (!searchInput.contains(e.target)) resultsContainer.classList.add('hidden'); });
    });
</script>

@endpush

<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bannerInput = document.getElementById('banner-image-input');
        const bannerPreview = document.getElementById('banner-image-preview');
        if (bannerInput && bannerPreview) {
            bannerInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    bannerPreview.src = URL.createObjectURL(file);
                    bannerPreview.classList.remove('hidden');
                }
            });
        }
    });

    var quillDesc = new Quill('#description-editor', {
        theme: 'snow'
    });
    
    // Initialize content if it's there
    var existingContent = document.querySelector('textarea[name="description"]').value;
    if (existingContent && quillDesc.root.innerHTML === '<p><br></p>') {
        // Only set it if quill is empty but textarea has content (just in case)
        quillDesc.root.innerHTML = existingContent;
    }

    var form = document.querySelector('#description-editor').closest('form');
    if (form) {
        form.addEventListener('submit', function() {
            var html = quillDesc.root.innerHTML;
            if (html === '<p><br></p>') html = '';
            document.querySelector('textarea[name="description"]').value = html;
        });
    }
</script>

@endsection