@extends('layouts.admin')

@section('header', 'New Collection')

@section('content')
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<div class="w-full space-y-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Add Collection</h1>
            <a href="{{ route('admin.collections.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">Cancel</a>
        </div>

        <form action="{{ route('admin.collections.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6" onsubmit="const btn = document.getElementById('create-collection-btn'); if (btn) { btn.disabled = true; btn.querySelector('.btn-spinner')?.classList.remove('hidden'); const lbl = btn.querySelector('.btn-label'); if (lbl) lbl.textContent = 'Saving...'; }">
            @csrf

            <div class="flex flex-col gap-6">
                <!-- Name -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Collection Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Winter Sale"
                        class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                        onkeyup="document.getElementById('slug').value = this.value.toLowerCase().trim().replace(/ /g, '-').replace(/[^\w-]+/g, '');">
                </div>

                <!-- Slug -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Slug</label>
                    <input type="text" name="slug" id="slug" value="{{ old('slug') }}" required placeholder="winter-sale"
                        class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>

                <!-- Description -->
                <div class="w-full space-y-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                    <div id="description-editor" class="w-full border border-gray-300 rounded-lg bg-white" style="height: 200px;">
                        {!! old('description') !!}
                    </div>
                    <textarea name="description" class="hidden">{{ old('description') }}</textarea>
                </div>

                
                <!-- Collection Banner Image -->
                <div class="w-full space-y-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Collection Banner Image (Optional)</label>
                    <div class="mb-3">
                        <img id="banner-image-preview" src="" class="w-64 h-32 object-cover rounded-lg border border-gray-200 hidden">
                    </div>
                    <input type="file" id="banner-image-input" name="banner_image" accept="image/*"
                        class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100 cursor-pointer">
                    <p class="text-xs text-gray-500 mt-1">Background banner for the frontend page header.</p>
                </div>

<!-- Active Status -->
                <div class="w-full space-y-6">
                    <label class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="h-4 w-4 border-gray-300 rounded text-black focus:ring-black">
                        <div>
                            <p class="text-sm font-bold text-gray-900 leading-none">Show in Storefront</p>
                            <p class="text-xs text-gray-500 mt-1">Make this collection visible for customer browsing</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Social SEO Section -->
            <div class="mt-8 pt-6 border-t border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Social SEO Metadata (OG & Twitter)</h3>
                <div class="flex flex-col gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Social Title</label>
                        <input type="text" name="social_title" value="{{ old('social_title') }}" placeholder="e.g. Shop the Winter Collection"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                        <p class="text-xs text-gray-500 mt-1">Leave blank to use the default collection name.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Social Image</label>
                        <input type="file" name="social_image" accept="image/*"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100">
                        <p class="text-xs text-gray-500 mt-1">Recommended size: 1200x630 pixels (for OG/Twitter cards).</p>
                    </div>

                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Meta Description</label>
                        <textarea name="social_description" rows="3" placeholder="Brief description for search engines and social shares..."
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">{{ old('social_description', old('meta_description')) }}</textarea>
                    </div>

                    <!-- Meta Keywords -->
                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Meta Keywords</label>
                        <input type="text" name="meta_keywords" placeholder="Keywords for SEO, comma separated..." value="{{ old('meta_keywords') }}"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>

                    <!-- AEO Use Case -->
                    <div class="w-full space-y-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">AEO Use Case</label>
                        <input type="text" name="aeo_use_case" placeholder="Use Case (e.g., Summer Collection)" value="{{ old('aeo_use_case') }}"
                            class="w-full border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    </div>
                </div>
            </div>

            @include('admin.partials.faqs-editor')
            <div class="pt-6 border-t border-gray-100 flex justify-end">
                <button id="create-collection-btn" type="submit" class="bg-gray-900 text-white px-8 py-2.5 rounded-lg text-sm font-bold hover:bg-black transition-colors inline-flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg class="btn-spinner hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span class="btn-label">Add Collection</span>
                </button>
            </div>
        </form>
    </div>
</div>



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