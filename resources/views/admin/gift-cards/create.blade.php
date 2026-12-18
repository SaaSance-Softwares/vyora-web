@extends('layouts.admin')
@section('header', 'Create Gift Card')
@section('content')
<div class="w-full space-y-6 pb-12">
    <form action="{{ route('admin.online-store.gift-cards.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <input type="hidden" name="type" id="cardType" value="{{ old('type', 'template') }}">

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Create Gift Card</h1>
                <p class="text-sm text-gray-500 mt-0.5">Publish a reusable storefront denomination or issue a direct gift card to a user.</p>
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
                    <span>Create Gift Card</span>
                </button>
            </div>
        </div>

        {{-- Mode Switcher --}}
        <div class="inline-flex items-center gap-1.5 p-1 bg-gray-100 rounded-xl border border-gray-200/70">
            <button type="button" onclick="switchType('template')" id="btn-template"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all bg-gray-900 text-white shadow-sm">
                Storefront Denomination
            </button>
            <button type="button" onclick="switchType('direct')" id="btn-direct"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all text-gray-600 hover:text-gray-900">
                Direct Gift to User
            </button>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            {{-- Main Form Column --}}
            <div class="xl:col-span-2 space-y-6">
                {{-- Amount --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Gift Card Value</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Set the face value in INR for this gift card.</p>
                    </div>
                    <div class="p-6">
                        <label for="amount" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Amount (₹) <span class="text-rose-500">*</span></label>
                        <div class="relative max-w-sm">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-sm">₹</span>
                            <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="1" step="1"
                                   class="w-full border border-gray-200 rounded-xl pl-8 pr-4 py-2.5 text-sm font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                   placeholder="e.g. 500" required>
                        </div>
                        @error('amount') <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Storefront template options --}}
                <div id="templateSection" class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-base font-bold text-gray-900">Storefront Settings</h2>
                        <p class="text-xs text-gray-500 mt-0.5">This denomination will appear on the Gift Cards page. Any number of users can purchase it — each purchase generates a unique redemption code.</p>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Display Name <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Classic ₹500 Gift Card"
                                       class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                            </div>
                            <div>
                                <label for="validity_days" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Validity (Days) <span class="text-gray-400 font-normal normal-case">(blank = no expiry)</span></label>
                                <input id="validity_days" type="number" name="validity_days" value="{{ old('validity_days') }}" min="1"
                                       class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                       placeholder="e.g. 365">
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Short Description <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                            <textarea id="description" name="description" rows="3" placeholder="e.g. Valid on all products. Shareable with anyone."
                                      class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent resize-none">{{ old('description') }}</textarea>
                        </div>

                        {{-- Background Image --}}
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Card Background Image <span class="text-gray-400 font-normal normal-case">(optional — converted to WebP)</span></label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                <label for="bg_image_input" class="flex flex-col items-center justify-center w-56 h-32 border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:border-gray-400 transition-all bg-gray-50/70 relative overflow-hidden shrink-0">
                                    <img id="bg_image_preview" src="" alt="" class="absolute inset-0 w-full h-full object-cover hidden">
                                    <div id="bg_image_placeholder" class="flex flex-col items-center justify-center gap-1.5 z-10">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">Upload Image</span>
                                    </div>
                                    <input type="file" id="bg_image_input" name="background_image" accept="image/*" class="hidden" onchange="previewBgImage(this)">
                                </label>
                                <div class="text-xs text-gray-500 leading-relaxed space-y-1">
                                    <p><span class="font-semibold text-gray-700">Supported:</span> JPG, PNG, WebP, GIF</p>
                                    <p><span class="font-semibold text-gray-700">Max size:</span> 5 MB</p>
                                    <p class="text-gray-400 pt-1">If no image is set, the card uses the automatic color theme based on amount.</p>
                                </div>
                            </div>
                            @error('background_image') <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Direct gift section --}}
                @php
                    $userOptions = $users->map(fn ($u) => [
                        'id'    => (string) $u->id,
                        'name'  => $u->name,
                        'email' => $u->email,
                        'phone' => $u->phone ?? '',
                        'label' => $u->name . ' — ' . $u->email . ($u->phone ? ' (' . $u->phone . ')' : ''),
                    ])->values();
                @endphp
                <div id="directSection" class="hidden bg-white border border-gray-100 rounded-2xl shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 rounded-t-2xl">
                        <h2 class="text-base font-bold text-gray-900">Assign To User</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Card activates immediately for this user and is not listed on the storefront.</p>
                    </div>
                    <div class="p-6 space-y-4">
                        <div x-data="{
                                open: false,
                                search: '',
                                selectedId: @js((string) old('assigned_to', '')),
                                users: @js($userOptions),
                                get selectedUser() {
                                    return this.users.find(u => u.id === this.selectedId) || null;
                                },
                                get filteredUsers() {
                                    const q = this.search.trim().toLowerCase();
                                    if (!q) return this.users;
                                    return this.users.filter(u =>
                                        (u.name && u.name.toLowerCase().includes(q)) ||
                                        (u.email && u.email.toLowerCase().includes(q)) ||
                                        (u.phone && u.phone.toLowerCase().includes(q))
                                    );
                                },
                                selectUser(user) {
                                    this.selectedId = user.id;
                                    this.open = false;
                                    this.search = '';
                                },
                                clearSelection() {
                                    this.selectedId = '';
                                    this.search = '';
                                }
                             }"
                             @click.outside="open = false"
                             class="relative">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Select User <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="assigned_to" id="assignedUser" x-model="selectedId">

                            <button type="button"
                                    @click="open = !open; if (open) $nextTick(() => $refs.userSearchInput.focus())"
                                    class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-left bg-white hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent flex items-center justify-between gap-2 transition-colors">
                                <span x-show="selectedUser" x-text="selectedUser ? selectedUser.label : ''" class="font-medium text-gray-900 truncate"></span>
                                <span x-show="!selectedUser" class="text-gray-400">— Search &amp; select a user —</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span x-show="selectedUser"
                                          @click.stop="clearSelection()"
                                          title="Clear selection"
                                          class="p-0.5 rounded-md text-gray-400 hover:text-gray-700 hover:bg-gray-100">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                    <svg class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </span>
                            </button>

                            <div x-show="open" x-cloak
                                 class="absolute z-30 mt-2 w-full bg-white border border-gray-100 rounded-2xl shadow-sm shadow-lg overflow-hidden">
                                <div class="p-2.5 border-b border-gray-100 bg-gray-50/70">
                                    <div class="relative">
                                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text"
                                               x-ref="userSearchInput"
                                               x-model="search"
                                               @keydown.escape.prevent="open = false"
                                               placeholder="Search by name, email, or phone..."
                                               class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                                    </div>
                                </div>
                                <div class="max-h-60 overflow-y-auto divide-y divide-gray-100">
                                    <template x-for="user in filteredUsers" :key="user.id">
                                        <button type="button"
                                                @click="selectUser(user)"
                                                class="w-full px-4 py-2.5 text-left hover:bg-gray-50 transition-colors flex items-center justify-between gap-3"
                                                :class="{ 'bg-gray-50': selectedId === user.id }">
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-gray-900 truncate" x-text="user.name"></div>
                                                <div class="text-xs text-gray-500 truncate">
                                                    <span x-text="user.email"></span>
                                                    <span x-show="user.phone" x-text="' · ' + user.phone"></span>
                                                </div>
                                            </div>
                                            <svg x-show="selectedId === user.id" class="w-4 h-4 text-gray-900 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        </button>
                                    </template>
                                    <div x-show="filteredUsers.length === 0" class="px-4 py-6 text-center text-xs text-gray-500">
                                        No users match "<span class="font-semibold" x-text="search"></span>".
                                    </div>
                                </div>
                            </div>

                            @error('assigned_to') <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-start gap-2.5 bg-amber-50 border border-amber-200 rounded-xl p-3.5">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <p class="text-xs text-amber-800">The assigned user <strong>cannot be deleted</strong> while they hold an active gift card.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Info Sidebar --}}
            <div class="space-y-6">
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                        <h2 class="text-sm font-bold text-gray-900">How Gift Cards Work</h2>
                    </div>
                    <div class="p-6 space-y-3 text-xs text-gray-600">
                        <div class="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50/70 border border-gray-100">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Unlimited purchases per storefront denomination</span>
                        </div>
                        <div class="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50/70 border border-gray-100">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Each purchase generates a unique encrypted code</span>
                        </div>
                        <div class="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50/70 border border-gray-100">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Buyers can share via WhatsApp, Email, or direct link</span>
                        </div>
                        <div class="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50/70 border border-gray-100">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Recipients can redeem balance directly at checkout</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function switchType(t) {
    document.getElementById('cardType').value = t;
    const tpl = document.getElementById('templateSection');
    const dir = document.getElementById('directSection');
    const btnT = document.getElementById('btn-template');
    const btnD = document.getElementById('btn-direct');
    const active   = 'px-4 py-2 text-xs font-bold rounded-lg transition-all bg-gray-900 text-white shadow-sm';
    const inactive = 'px-4 py-2 text-xs font-bold rounded-lg transition-all text-gray-600 hover:text-gray-900';
    if (t === 'template') {
        tpl.classList.remove('hidden'); dir.classList.add('hidden');
        btnT.className = active; btnD.className = inactive;
    } else {
        tpl.classList.add('hidden'); dir.classList.remove('hidden');
        btnD.className = active; btnT.className = inactive;
    }
}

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

document.addEventListener('DOMContentLoaded', function () {
    const initialType = document.getElementById('cardType')?.value || 'template';
    if (initialType === 'direct') {
        switchType('direct');
    }
});
</script>
@endpush
@endsection
