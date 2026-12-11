@extends('admin.whatsapp.layout')

@section('title', 'WhatsApp Inbox')

@section('whatsapp_content')
<div class="w-full space-y-6" x-data="whatsappChat()">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">WhatsApp Inbox</h1>
            <p class="text-sm text-gray-500 mt-0.5">Live two-way customer messaging, unread tracking, and approved Meta template dispatch.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.whatsapp.templates.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Templates Library
            </a>
            <button type="button" @click="openCustomerModal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Chat
            </button>
        </div>
    </div>

    {{-- ===== SPLIT INBOX WORKSPACE ===== --}}
    <div class="flex h-[calc(100vh-11.5rem)] min-h-[560px] bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

        {{-- Left Sidebar: Conversations --}}
        <div class="w-full md:w-[340px] lg:w-[380px] border-r border-gray-100 flex flex-col bg-gray-50/40 relative shrink-0"
             :class="activeConvId ? 'hidden md:flex' : 'flex'">

            {{-- Search & Filter --}}
            <div class="p-4 border-b border-gray-100 bg-white space-y-3 z-20 relative">
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" x-model="searchQuery" @input.debounce.400ms="searchCustomers"
                               class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                               placeholder="Filter chats or start new...">
                    </div>
                    <button type="button" @click="openCustomerModal"
                            class="px-3 py-2.5 bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 rounded-xl transition-colors flex items-center justify-center shrink-0"
                            title="Browse all customers">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </button>
                </div>

                {{-- Inbox Filter Pills --}}
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="filterMode = 'all'"
                            :class="filterMode === 'all' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            class="px-3 py-1 rounded-lg text-[11px] font-bold border transition-colors">
                        All
                    </button>
                    <button type="button" @click="filterMode = 'unread'"
                            :class="filterMode === 'unread' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            class="px-3 py-1 rounded-lg text-[11px] font-bold border transition-colors inline-flex items-center gap-1.5">
                        <span>Unread</span>
                        <span x-show="totalUnread() > 0" class="px-1.5 py-0.2 rounded bg-[#25D366] text-white text-[10px]" x-text="totalUnread()"></span>
                    </button>
                </div>

                {{-- Customer Search Results Dropdown --}}
                <div x-show="searchResults.length > 0" @click.away="searchResults = []" style="display: none;"
                     class="absolute left-4 right-4 mt-1 bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden max-h-60 overflow-y-auto z-30">
                    <div class="px-3 py-2 bg-gray-50 border-b border-gray-100 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Start New Conversation
                    </div>
                    <template x-for="cust in searchResults" :key="cust.id">
                        <button type="button" @click="startNewConversation(cust)"
                                class="w-full text-left px-4 py-2.5 border-b border-gray-50 hover:bg-gray-50 flex flex-col transition-colors">
                            <span class="font-bold text-xs text-gray-900" x-text="cust.name"></span>
                            <span class="text-[11px] font-mono text-gray-500" x-text="cust.phone"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Conversations List --}}
            <div class="flex-1 overflow-y-auto divide-y divide-gray-100">
                <template x-for="conv in filteredConversations()" :key="conv.id">
                    <button type="button" @click="openConversation(conv.id, conv.customer_name || conv.phone_number, conv.phone_number)"
                            class="w-full text-left p-4 hover:bg-white transition-colors focus:outline-none flex items-center gap-3"
                            :class="activeConvId === conv.id ? 'bg-white border-l-4 border-l-[#25D366]' : 'border-l-4 border-l-transparent'">
                        <div class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center text-xs font-black uppercase shrink-0"
                             x-text="(conv.customer_name || conv.phone_number || '?').substring(0, 2)"></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex justify-between items-center gap-2">
                                <span class="font-bold text-gray-900 text-sm truncate" x-text="conv.customer_name || conv.phone_number"></span>
                                <span x-show="conv.messages_count > 0"
                                      class="bg-[#25D366] text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full shrink-0"
                                      x-text="conv.messages_count"></span>
                            </div>
                            <p class="text-xs font-mono text-gray-400 truncate mt-0.5" x-text="conv.phone_number"></p>
                        </div>
                    </button>
                </template>
                <div x-show="filteredConversations().length === 0" style="display: none;" class="p-10 text-center text-gray-400 text-xs font-medium">
                    No conversations match this filter.
                </div>
            </div>
        </div>

        {{-- Right Main Chat Area --}}
        <div class="flex-1 flex flex-col bg-white relative"
             :class="activeConvId ? 'flex' : 'hidden md:flex'">

            {{-- Empty State --}}
            <div x-show="!activeConvId" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-50/60 z-10 p-6 text-center">
                <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-[#25D366]" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
                </div>
                <h3 class="text-base font-bold text-gray-900">Select a Conversation</h3>
                <p class="text-xs text-gray-500 mt-1 max-w-xs">Pick a customer thread on the left or click New Chat to message any customer with a phone number.</p>
            </div>

            {{-- Chat Header --}}
            <div class="px-5 py-3.5 border-b border-gray-100 bg-white flex items-center justify-between gap-3" x-show="activeConvId">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="activeConvId = null" class="md:hidden p-1.5 rounded-lg border border-gray-200 text-gray-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <div class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center text-xs font-black uppercase shrink-0">
                        <span x-text="activeName ? activeName.substring(0, 2) : '?'"></span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-sm text-gray-900 truncate" x-text="activeName || activePhone"></h3>
                        <p x-show="activePhone" class="text-xs font-mono text-gray-400 truncate" x-text="activePhone"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- Send Template Dropdown --}}
                    <div class="relative" x-data="{ openTemplate: false }">
                        <button @click="openTemplate = !openTemplate" type="button"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            Send Template
                        </button>

                        <div x-show="openTemplate" @click.away="openTemplate = false" style="display: none;"
                             class="absolute right-0 mt-2 w-72 bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden z-30">
                            <div class="px-3.5 py-2.5 bg-gray-50 border-b border-gray-100">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Approved Templates (24h+)</p>
                            </div>
                            <div class="max-h-64 overflow-y-auto p-1.5 divide-y divide-gray-50">
                                @forelse($templates as $template)
                                    <button type="button" @click="sendTemplate('{{ $template->name }}'); openTemplate = false"
                                            class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                                        <div class="font-bold text-gray-900">{{ $template->name }}</div>
                                        <div class="text-[10px] text-gray-400 uppercase mt-0.5">{{ $template->category }}</div>
                                    </button>
                                @empty
                                    <div class="p-4 text-xs text-center text-gray-500">No approved templates found.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <span class="flex h-2.5 w-2.5 relative" title="Live Connection">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#25D366] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#25D366]"></span>
                    </span>
                </div>
            </div>

            {{-- Messages Window --}}
            <div class="flex-1 overflow-y-auto p-6 bg-[#EFEAE2] flex flex-col space-y-3" id="chat-window" x-show="activeConvId">
                <template x-for="msg in messages" :key="msg.id">
                    <div class="flex flex-col max-w-[78%]" :class="msg.direction === 'outbound' ? 'self-end items-end' : 'self-start items-start'">
                        <div class="px-4 py-2.5 rounded-2xl shadow-sm text-sm relative"
                             :class="msg.direction === 'outbound' ? 'bg-[#D9FDD3] text-gray-900 rounded-tr-sm' : 'bg-white text-gray-900 rounded-tl-sm'">
                            <div x-show="msg.type === 'template'" class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1 border-b border-gray-200/60 pb-1">Template Message</div>
                            <div class="whitespace-pre-wrap leading-relaxed" x-text="msg.body"></div>
                            <div class="flex items-center gap-1 mt-1 justify-end">
                                <span class="text-[10px] text-gray-500" x-text="msg.created_at"></span>
                                <template x-if="msg.direction === 'outbound'">
                                    <span class="inline-flex items-center" :title="msg.status ? msg.status.charAt(0).toUpperCase() + msg.status.slice(1) : 'Sent'">
                                        {{-- Failed --}}
                                        <svg x-show="msg.status === 'failed'" class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{-- Double Tick (Delivered = gray, Read = blue) --}}
                                        <svg x-show="msg.status === 'delivered' || msg.status === 'read'" class="w-4 h-3.5" :class="msg.status === 'read' ? 'text-[#53bdeb]' : 'text-gray-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1.5 12.5l4.5 4.5L15 8"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.5 12.5l4.5 4.5L22 8"/>
                                        </svg>
                                        {{-- Single Tick (Sent / Pending = gray) --}}
                                        <svg x-show="msg.status !== 'delivered' && msg.status !== 'read' && msg.status !== 'failed'" class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
                <div x-show="loading" class="text-xs text-gray-500 text-center py-4 font-medium">Loading messages...</div>
            </div>

            {{-- Input Area --}}
            <div class="p-4 bg-gray-50/70 border-t border-gray-100" x-show="activeConvId">
                <form @submit.prevent="sendMessage" class="flex gap-2.5">
                    <input type="text" x-model="newMessage" placeholder="Type a free-form message..."
                           class="flex-1 bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                           :disabled="sending">
                    <button type="submit"
                            class="bg-[#25D366] hover:bg-[#1DA851] text-white rounded-xl px-5 py-2.5 text-xs font-bold transition-colors disabled:opacity-50 inline-flex items-center gap-1.5 shadow-sm"
                            :disabled="!newMessage.trim() || sending">
                        <span x-show="!sending">Send</span>
                        <svg x-show="!sending" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <svg x-show="sending" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                </form>
                <p class="text-[11px] text-gray-400 mt-2 text-center">Meta's 24-hour customer service window applies to free-form messages. Use "Send Template" outside 24 hours.</p>
            </div>
        </div>
    </div>

    {{-- Customer Selection Modal --}}
    <div x-show="showCustomerModal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md overflow-hidden flex flex-col max-h-[80vh]" @click.away="showCustomerModal = false">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Start New Chat</h3>
                    <p class="text-xs text-gray-500">Select a customer with a phone number.</p>
                </div>
                <button type="button" @click="showCustomerModal = false" class="text-gray-400 hover:text-gray-900 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-3 border-b border-gray-100">
                <input type="text" x-model="modalFilter" placeholder="Filter customers..."
                       class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>

            <div class="flex-1 overflow-y-auto p-2 divide-y divide-gray-50">
                <div x-show="loadingCustomers" class="flex justify-center p-8">
                    <svg class="w-6 h-6 animate-spin text-[#25D366]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </div>

                <div x-show="!loadingCustomers && filteredModalCustomers().length === 0" class="text-center p-8 text-xs text-gray-500">
                    No customers found with phone numbers.
                </div>

                <template x-for="cust in filteredModalCustomers()" :key="cust.id">
                    <button type="button" @click="startNewConversation(cust)"
                            class="w-full text-left px-3.5 py-3 hover:bg-gray-50 flex items-center justify-between transition-colors rounded-xl">
                        <div>
                            <span class="font-bold text-xs text-gray-900 block" x-text="cust.name"></span>
                            <span class="text-[11px] font-mono text-gray-500 block" x-text="cust.phone"></span>
                        </div>
                        <span class="px-2.5 py-1 bg-gray-900 text-white rounded-lg text-[11px] font-semibold">Chat</span>
                    </button>
                </template>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('alpine:init', () => {
    const BASE_URL = '{{ route('admin.whatsapp.index') }}';

    Alpine.data('whatsappChat', () => ({
        conversations: @json($conversations),
        filterMode: 'all',
        modalFilter: '',
        activeConvId: null,
        activeName: null,
        activePhone: null,
        messages: [],
        newMessage: '',
        loading: false,
        sending: false,
        pollInterval: null,
        convPollInterval: null,
        searchQuery: '',
        searchResults: [],
        showCustomerModal: false,
        allCustomers: [],
        loadingCustomers: false,

        init() {
            this.convPollInterval = setInterval(() => {
                this.fetchConversations();
            }, 3000);
        },

        totalUnread() {
            return this.conversations.reduce((sum, c) => sum + (parseInt(c.messages_count) || 0), 0);
        },

        filteredConversations() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.conversations.filter(c => {
                if (this.filterMode === 'unread' && !(parseInt(c.messages_count) > 0)) return false;
                if (!q) return true;
                return (c.customer_name || '').toLowerCase().includes(q) || (c.phone_number || '').toLowerCase().includes(q);
            });
        },

        filteredModalCustomers() {
            const q = this.modalFilter.trim().toLowerCase();
            if (!q) return this.allCustomers;
            return this.allCustomers.filter(c =>
                (c.name || '').toLowerCase().includes(q) || (c.phone || '').toLowerCase().includes(q)
            );
        },

        async fetchConversations() {
            try {
                const res = await fetch(`${BASE_URL}/conversations`);
                const data = await res.json();
                this.conversations = data.conversations;
                if (this.activeConvId) {
                    const active = this.conversations.find(c => c.id === this.activeConvId);
                    if (active) {
                        this.activeName = active.customer_name || active.phone_number;
                        this.activePhone = active.phone_number;
                    }
                }
            } catch (err) {
                console.error('Failed to fetch conversations', err);
            }
        },

        async openCustomerModal() {
            this.showCustomerModal = true;
            this.loadingCustomers = true;
            this.modalFilter = '';
            try {
                const res = await fetch(`${BASE_URL}/customers/search?all=1`);
                this.allCustomers = await res.json();
            } catch (e) {
                console.error(e);
            } finally {
                this.loadingCustomers = false;
            }
        },

        async searchCustomers() {
            if (this.searchQuery.length < 2) {
                this.searchResults = [];
                return;
            }
            try {
                const res = await fetch(`${BASE_URL}/customers/search?q=${encodeURIComponent(this.searchQuery)}`);
                this.searchResults = await res.json();
            } catch (e) {
                console.error(e);
            }
        },

        async startNewConversation(customer) {
            this.searchResults = [];
            this.searchQuery = '';
            this.showCustomerModal = false;

            try {
                const res = await fetch(`${BASE_URL}/conversations/start`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ name: customer.name, phone: customer.phone })
                });
                const data = await res.json();

                if (data.success) {
                    await this.fetchConversations();
                    this.openConversation(data.conversation.id, data.conversation.name, data.conversation.phone);
                }
            } catch (e) {
                console.error(e);
            }
        },

        openConversation(id, name, phone) {
            this.activeConvId = id;
            this.activeName = name;
            this.activePhone = phone;
            this.messages = [];
            this.loading = true;

            this.fetchMessages();

            if (this.pollInterval) clearInterval(this.pollInterval);
            this.pollInterval = setInterval(() => {
                this.fetchMessages(false);
            }, 3000);
        },

        async fetchMessages(scrollToBottom = true) {
            if (!this.activeConvId) return;
            try {
                const res = await fetch(`${BASE_URL}/conversations/${this.activeConvId}/messages`);
                const data = await res.json();

                const previousCount = this.messages.length;
                this.messages = data.messages;

                if (scrollToBottom || this.messages.length > previousCount) {
                    this.$nextTick(() => {
                        const win = document.getElementById('chat-window');
                        if (win) win.scrollTop = win.scrollHeight;
                    });
                }
            } catch (err) {
                console.error('Failed to fetch messages', err);
            } finally {
                this.loading = false;
            }
        },

        async sendMessage() {
            if (!this.newMessage.trim() || !this.activeConvId) return;

            const msgText = this.newMessage;
            this.newMessage = '';
            this.sending = true;

            try {
                const res = await fetch(`${BASE_URL}/conversations/${this.activeConvId}/messages`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ message: msgText })
                });

                if (res.ok) {
                    await this.fetchMessages(true);
                } else {
                    alert('Failed to send message. Please ensure the 24-hour window is active.');
                }
            } catch (err) {
                console.error(err);
                alert('Network error.');
            } finally {
                this.sending = false;
            }
        },

        async sendTemplate(templateName) {
            if (!this.activeConvId || !templateName) return;

            this.sending = true;

            try {
                const res = await fetch(`${BASE_URL}/conversations/${this.activeConvId}/template`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ template_name: templateName })
                });

                if (res.ok) {
                    await this.fetchMessages(true);
                } else {
                    alert('Failed to send template. Verify template status in Meta.');
                }
            } catch (err) {
                console.error(err);
                alert('Network error.');
            } finally {
                this.sending = false;
            }
        }
    }));
});
</script>
@endsection
