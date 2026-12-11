@extends('layouts.admin')
@section('header', 'Edit Gift Card Template')
@section('content')
<div class="w-full space-y-6 pb-12">
    <form action="{{ route('admin.online-store.gift-cards.update', $giftCard) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">Edit Gift Card Template</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $giftCard->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $giftCard->is_active ? 'Live' : 'Hidden' }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-0.5">Update denomination amount, storefront copy, validity, and card artwork.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.online-store.gift-cards.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Gift Cards</span>
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Save Changes</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            {{-- Left 2 Columns --}}
            <div class="xl:col-span-2 space-y-6">
                {{-- Amount --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Gift Card Value</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Face value in INR for this storefront denomination.</p>
                    </div>
                    <div class="p-6">
                        <label for="amount" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Amount (₹) <span class="text-rose-500">*</span></label>
                        <div class="relative max-w-sm">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-sm">₹</span>
                            <input id="amount" type="number" name="amount" value="{{ old('amount', $giftCard->amount) }}" min="1" step="1"
                                   class="w-full border border-gray-200 rounded-xl pl-8 pr-4 py-2.5 text-sm font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                   placeholder="e.g. 500" required>
                        </div>
                        @error('amount') <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Storefront Settings --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Storefront Settings</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Update the display options and validity for the storefront.</p>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Display Name <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                                <input id="name" type="text" name="name" value="{{ old('name', $giftCard->name) }}" placeholder="e.g. Classic ₹500 Gift Card"
                                       class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                            <div>
                                <label for="validity_days" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Validity (Days) <span class="text-gray-400 font-normal normal-case">(blank = no expiry)</span></label>
                                <input id="validity_days" type="number" name="validity_days" value="{{ old('validity_days', $giftCard->validity_days) }}" min="1"
                                       class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                       placeholder="e.g. 365">
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Short Description <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                            <textarea id="description" name="description" rows="3" placeholder="e.g. Valid on all products. Shareable with anyone."
                                      class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent resize-none">{{ old('description', $giftCard->description) }}</textarea>
                        </div>

                        {{-- Background Image --}}
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Card Background Image <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                <label for="bg_image_input" class="flex flex-col items-center justify-center w-56 h-32 border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:border-gray-400 transition-all bg-gray-50/70 relative overflow-hidden shrink-0">
                                    <img id="bg_image_preview" src="{{ $giftCard->background_image ? url($giftCard->background_image) : '' }}" alt="" class="absolute inset-0 w-full h-full object-cover {{ $giftCard->background_image ? '' : 'hidden' }}">
                                    <div id="bg_image_placeholder" class="flex flex-col items-center justify-center gap-1.5 z-10 {{ $giftCard->background_image ? 'hidden' : '' }}">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">Upload Image</span>
                                    </div>
                                    <input type="file" id="bg_image_input" name="background_image" accept="image/*" class="hidden" onchange="previewBgImage(this)">
                                </label>
                                <div class="text-xs text-gray-500 leading-relaxed space-y-1">
                                    <p><span class="font-semibold text-gray-700">Supported:</span> JPG, PNG, WebP, GIF</p>
                                    <p><span class="font-semibold text-gray-700">Max size:</span> 5 MB</p>
                                    <p class="text-gray-400 pt-1">If no image is set, the card uses the automatic color theme based on amount.</p>
                                    @if($giftCard->background_image)
                                        <p class="pt-1 text-emerald-600 font-semibold">Custom background image currently active.</p>
                                    @endif
                                </div>
                            </div>
                            @error('background_image') <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Summary Sidebar --}}
            <div class="space-y-6">
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-sm font-bold text-gray-900">Template Summary</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex items-center justify-between p-4 bg-gray-50/70 rounded-xl border border-gray-100">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Created</p>
                                <p class="text-xs font-bold text-gray-900 mt-1">{{ $giftCard->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </div>
                        </div>
                        <a href="{{ route('admin.online-store.gift-cards.show', $giftCard->id) }}"
                           class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                            <span>View Issued Cards</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function previewBgImage(input) {
    const preview = document.getElementById('bg_image_preview');
    const placeholder = document.getElementById('bg_image_placeholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endpush
@endsection
