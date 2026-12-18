@extends('admin.whatsapp.layout')

@section('whatsapp_content')
<div class="w-full" x-data="templateBuilder()">
    
    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden mb-6">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Advanced Template Builder</h2>
                <p class="text-sm text-gray-500">Design a message template and submit to Meta for approval.</p>
            </div>
            <a href="{{ route('admin.whatsapp.templates.index') }}" class="text-sm font-bold text-gray-500 hover:text-gray-900 transition-colors">
                &larr; Back to Library
            </a>
        </div>

        @if(session('error'))
        <div class="px-6 py-4 bg-red-50 text-red-600 text-sm font-bold border-b border-red-100">
            {{ session('error') }}
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                alert("Error: {{ addslashes(session('error')) }}");
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        </script>
        @endif

        <form action="{{ route('admin.whatsapp.templates.store') }}" method="POST" id="templateForm">
            @csrf

            <div class="flex flex-col lg:flex-row gap-6 p-6">
                {{-- Main Form --}}
                <div class="flex-1 space-y-8">

            {{-- Basic Info --}}
            <div class="space-y-6">
                <div>
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Template Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="templateName" 
                        @input="templateName = templateName.toLowerCase().replace(/[^a-z0-9_]/g, '_').replace(/_+/g, '_')"
                        class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400"
                        placeholder="e.g. order_shipped_v2" required>
                    <p class="mt-2 text-[10px] text-gray-500">Automatically formatted to Meta standards (lowercase, underscores).</p>
                    @error('name')<span class="text-red-500 text-xs mt-1 block">{{ $message }}</span>@enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Category <span class="text-red-500">*</span></label>
                        <select name="category" class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm font-medium text-gray-900" required>
                            <option value="MARKETING" {{ old('category') == 'MARKETING' ? 'selected' : '' }}>Marketing (Promotions, updates)</option>
                            <option value="UTILITY" {{ old('category') == 'UTILITY' ? 'selected' : '' }}>Utility (Order updates, accounts)</option>
                            <option value="AUTHENTICATION" {{ old('category') == 'AUTHENTICATION' ? 'selected' : '' }}>Authentication (OTPs)</option>
                        </select>
                        @error('category')<span class="text-red-500 text-xs mt-1 block">{{ $message }}</span>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Language <span class="text-red-500">*</span></label>
                        <select name="language" class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm font-medium text-gray-900" required>
                            <option value="en_US" {{ old('language') == 'en_US' ? 'selected' : '' }}>English (US)</option>
                            <option value="en_GB" {{ old('language') == 'en_GB' ? 'selected' : '' }}>English (UK)</option>
                            <option value="hi" {{ old('language') == 'hi' ? 'selected' : '' }}>Hindi</option>
                            <option value="es" {{ old('language') == 'es' ? 'selected' : '' }}>Spanish</option>
                        </select>
                        @error('language')<span class="text-red-500 text-xs mt-1 block">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <hr class="border-gray-100">

            {{-- Components --}}
            <div class="space-y-6">
                <h3 class="text-sm font-bold text-gray-900">Message Components</h3>

                {{-- Header --}}
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between mb-4">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500">Header (Optional)</label>
                        <select name="header_type" x-model="headerType" class="bg-white border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-lg px-3 py-1.5 text-xs font-medium text-gray-900">
                            <option value="NONE">None</option>
                            <option value="TEXT">Text</option>
                            <option value="IMAGE">Image</option>
                        </select>
                    </div>
                    
                    <div x-show="headerType === 'IMAGE'" class="space-y-4" style="display: none;">
                        <div class="p-3 bg-amber-50 rounded-lg border border-amber-200">
                            <p class="text-xs text-amber-700">
                                <strong>Important:</strong> Image headers cannot be created directly from this Admin Panel. To use an Image header, you must first create the template inside your <strong>Meta Business Manager</strong>, and then click "Sync Templates" on the main WhatsApp page.
                            </p>
                        </div>
                    </div>

                    <div x-show="headerType === 'TEXT'" class="space-y-4" style="display: none;">
                        <input type="text" name="header_text" x-model="headerText"
                            class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm text-gray-900"
                            placeholder="e.g. Hello {customer_name}">
                        <p class="text-[10px] text-gray-500">Max 60 chars. Supports 1 variable (e.g. {customer_name}).</p>
                        
                        <div x-show="headerText.includes('{') && headerText.includes('}')" class="p-3 bg-blue-50/50 rounded-xl border border-blue-100" style="display: none;">
                            <label class="block text-[10px] font-bold text-blue-800 mb-1">Example for Header Variable</label>
                            <input type="text" name="header_example" class="w-full bg-white border-0 ring-1 ring-inset ring-blue-200 focus:ring-2 focus:ring-inset focus:ring-blue-500 rounded-lg px-3 py-2 text-xs text-gray-900" placeholder="e.g. Karan">
                        </div>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200">
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-4">Body Text <span class="text-red-500">*</span></label>
                    <textarea name="body_text" x-model="bodyText" rows="5" 
                        class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm text-gray-900"
                        placeholder="Hi {customer_name}, your order {order_number} has shipped!" required></textarea>
                    <p class="mt-2 text-[10px] text-gray-500">Max 1024 chars. Use {variable_name} syntax for dynamic data. E.g. {customer_name}</p>
                    
                    {{-- Dynamic Body Examples --}}
                    <div x-show="bodyVariables.length > 0" class="mt-4 p-4 bg-blue-50/50 rounded-xl border border-blue-100 space-y-3" style="display: none;">
                        <p class="text-[10px] font-bold text-blue-800 uppercase tracking-wider">Provide Examples for Variables</p>
                        <template x-for="varName in bodyVariables" :key="varName">
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold text-blue-900 w-auto min-w-[80px]" x-text="'{'+varName+'}'"></span>
                                <input type="text" :name="'body_examples['+varName+']'" required
                                    class="flex-1 bg-white border-0 ring-1 ring-inset ring-blue-200 focus:ring-2 focus:ring-inset focus:ring-blue-500 rounded-lg px-3 py-2 text-xs text-gray-900" 
                                    :placeholder="'Example for ' + varName">
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200">
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-4">Footer (Optional)</label>
                    <input type="text" name="footer_text"
                        class="w-full bg-white border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-[#25D366] rounded-xl px-4 py-3 text-sm text-gray-900"
                        placeholder="e.g. Thanks for choosing Vyora!">
                    <p class="mt-2 text-[10px] text-gray-500">Max 60 chars. Appears in small text at the bottom. No variables allowed.</p>
                </div>

                {{-- Buttons --}}
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between mb-4">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500">Buttons (Optional)</label>
                        <button type="button" @click="addButton" x-show="buttons.length < 3" class="text-xs font-bold text-[#25D366] hover:text-[#1DA851]">+ Add Button</button>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(btn, index) in buttons" :key="index">
                            <div class="p-4 bg-white rounded-xl border border-gray-200 relative">
                                <button type="button" @click="removeButton(index)" class="absolute top-4 right-4 text-gray-400 hover:text-red-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 pr-8">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-500 mb-1">Button Type</label>
                                        <select x-model="btn.type" :name="'buttons['+index+'][type]'" class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900">
                                            <option value="URL">Click to Visit Website / Shop (URL)</option>
                                            <option value="PHONE_NUMBER">Click to Call (Phone Number)</option>
                                            <option value="COPY_CODE">Copy Offer / Coupon Code</option>
                                            <option value="QUICK_REPLY">Quick Reply</option>
                                            <option value="OTP">Authentication (OTP - Copy Code)</option>
                                        </select>
                                    </div>
                                    <div x-show="btn.type !== 'COPY_CODE'">
                                        <label class="block text-[10px] font-bold text-gray-500 mb-1">Button Text</label>
                                        <input type="text" x-model="btn.text" :name="'buttons['+index+'][text]'" :required="btn.type !== 'COPY_CODE'"
                                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900" placeholder="e.g. Shop Now / Visit Website">
                                    </div>
                                    <div x-show="btn.type === 'COPY_CODE'" style="display: none;">
                                        <label class="block text-[10px] font-bold text-gray-500 mb-1">Sample Coupon Code</label>
                                        <input type="text" x-model="btn.coupon_code" :name="'buttons['+index+'][coupon_code]'" maxlength="15"
                                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs font-mono text-gray-900" placeholder="e.g. DOPE20">
                                    </div>
                                </div>

                                <div x-show="btn.type === 'URL'" class="space-y-3" style="display: none;">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-500 mb-1">URL</label>
                                        <input type="text" x-model="btn.url" :name="'buttons['+index+'][url]'"
                                            class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900" placeholder="{{ url('/') }}/track/{tracking_number}">
                                        <p class="mt-1 text-[10px] text-gray-500">Supports 1 variable at the end: {tracking_number} or {tracking_url}</p>
                                    </div>
                                    <div x-show="btn.url && btn.url.includes('{') && btn.url.includes('}')" style="display: none;">
                                        <label class="block text-[10px] font-bold text-blue-800 mb-1">URL Example</label>
                                        <input type="text" :name="'buttons['+index+'][url_example]'"
                                            class="w-full bg-white border-0 ring-1 ring-inset ring-blue-200 focus:ring-2 focus:ring-inset focus:ring-blue-500 rounded-lg px-3 py-2 text-xs text-gray-900" placeholder="e.g. 123456">
                                    </div>
                                </div>

                                <div x-show="btn.type === 'PHONE_NUMBER'" style="display: none;">
                                    <label class="block text-[10px] font-bold text-gray-500 mb-1">Phone Number (with Country Code)</label>
                                    <input type="text" x-model="btn.phone_number" :name="'buttons['+index+'][phone_number]'"
                                        class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900" placeholder="+1234567890">
                                </div>
                            </div>
                        </template>
                        <p x-show="buttons.length === 0" class="text-xs text-gray-400 italic">No buttons added.</p>
                    </div>
                </div>
                    </div>
                </div>
                
                {{-- Sidebar: Live WhatsApp Preview + Dynamic Variables --}}
                <div class="w-full lg:w-80 space-y-6">
                    {{-- Live WhatsApp Preview --}}
                    <div class="bg-[#EFEAE2] rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        <div class="bg-[#075E54] text-white px-4 py-2.5 flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center font-bold text-[11px]">DS</div>
                            <div>
                                <div class="text-xs font-bold">Dope Style</div>
                                <div class="text-[10px] text-white/75">Template Preview</div>
                            </div>
                        </div>
                        <div class="p-3.5">
                            <div class="bg-white rounded-xl rounded-tl-sm shadow-sm overflow-hidden">
                                <template x-if="headerType === 'IMAGE'">
                                    <div class="h-32 bg-gray-100 flex items-center justify-center text-gray-400 text-xs border-b border-gray-100">
                                        [Header Image Banner]
                                    </div>
                                </template>
                                <div class="p-3 space-y-1.5">
                                    <template x-if="headerType === 'TEXT' && headerText">
                                        <div class="font-bold text-xs text-gray-900" x-text="headerText"></div>
                                    </template>
                                    <div class="text-xs text-gray-800 whitespace-pre-line leading-relaxed" x-text="bodyText || 'Your template message body will appear here...'"></div>
                                </div>
                                <template x-if="buttons.length > 0">
                                    <div class="border-t border-gray-100 divide-y divide-gray-100 bg-gray-50/50">
                                        <template x-for="(b, bIdx) in buttons" :key="bIdx">
                                            <div class="py-2 px-3 text-center text-xs font-bold text-[#00A5F4]" x-text="b.type === 'COPY_CODE' ? ('Copy Offer Code (' + (b.coupon_code || 'CODE') + ')') : (b.text || b.type)"></div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5">
                        <h3 class="text-xs font-black uppercase tracking-widest text-blue-800 mb-3">Dynamic Variables</h3>
                        <p class="text-xs text-blue-900/80 mb-4">Use these variables in your template to inject real data automatically.</p>
                        
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-[10px] font-bold text-blue-700 uppercase tracking-wide mb-2">Order Events</h4>
                                <ul class="space-y-1">
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{customer_name}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{order_number}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{order_total}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{product_names}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{tracking_number}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{tracking_url}</li>
                                </ul>
                            </div>
                            
                            <div>
                                <h4 class="text-[10px] font-bold text-blue-700 uppercase tracking-wide mb-2">Account Events</h4>
                                <ul class="space-y-1">
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{customer_email}</li>
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{customer_phone}</li>
                                </ul>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-blue-700 uppercase tracking-wide mb-2">Abandoned Carts</h4>
                                <ul class="space-y-1 mb-3">
                                    <li class="text-xs font-mono bg-white px-2.5 py-1.5 rounded border border-blue-100 text-blue-900">{product_name}</li>
                                    <li class="text-xs font-mono bg-white px-2.5 py-1.5 rounded border border-blue-100 text-blue-900">{cart_token}</li>
                                </ul>
                                <div class="bg-blue-100/60 p-3 rounded-lg text-xs sm:text-sm leading-relaxed text-blue-900 border border-blue-200 break-words">
                                    <strong>To setup abandoned carts:</strong> Create a Marketing template named <code>abandoned_cart</code> in Meta. Set Header to Image (the product image is sent automatically). Map <code>{cart_token}</code> to a Dynamic URL button formatted like: <code class="block mt-1.5 bg-white/80 px-2 py-1 rounded border border-blue-200 text-xs break-all select-all">{{ url('/cart/recover') }}/@{{1}}</code>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-blue-700 uppercase tracking-wide mb-2">Product Reviews (Auto-Send)</h4>
                                <ul class="space-y-1 mb-3">
                                    <li class="text-xs font-mono bg-white px-2.5 py-1.5 rounded border border-blue-100 text-blue-900">@{{1}} → Customer Name</li>
                                    <li class="text-xs font-mono bg-white px-2.5 py-1.5 rounded border border-blue-100 text-blue-900">@{{2}} → Product / Order</li>
                                </ul>
                                <div class="bg-blue-100/60 p-3 rounded-lg text-xs sm:text-sm leading-relaxed text-blue-900 border border-blue-200 break-words">
                                    <strong>To setup auto product reviews:</strong> Create a Utility/Marketing template named <code>product_review_request</code>. Use <code>@{{1}}</code> for customer name and <code>@{{2}}</code> for product/order name. Add a <strong>Dynamic URL</strong> button: <code class="block mt-1.5 bg-white/80 px-2 py-1 rounded border border-blue-200 text-xs break-all select-all">{{ url('/review') }}/@{{1}}</code>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-[10px] font-bold text-blue-700 uppercase tracking-wide mb-2">Authentication</h4>
                                <ul class="space-y-1">
                                    <li class="text-xs font-mono bg-white px-2 py-1 rounded border border-blue-100 text-blue-900">{otp}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-3 bg-gray-50/50">
                <a href="{{ route('admin.whatsapp.templates.index') }}" class="px-5 py-3 border border-gray-200 text-sm font-bold rounded-xl text-gray-600 hover:bg-gray-50 transition-all">
                    Cancel
                </a>
                <button type="submit" 
                        :disabled="headerType === 'IMAGE'"
                        :class="headerType === 'IMAGE' ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#1DA851]'"
                        class="px-8 py-3 bg-[#25D366] text-white text-sm font-bold rounded-xl transition-all shadow-sm shadow-[#25D366]/30">
                    Submit for Approval
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('templateBuilder', () => ({
        templateName: '{{ old("name", "") }}',
        headerType: 'NONE',
        headerText: '',
        bodyText: '',
        buttons: [],
        
        get bodyVariables() {
            // Find all instances of {variable}
            const regex = /\{([a-zA-Z0-9_]+)\}/g;
            const matches = [...this.bodyText.matchAll(regex)];
            // Extract the variable names, make unique
            const vars = [...new Set(matches.map(m => m[1]))];
            return vars;
        },

        addButton() {
            if (this.buttons.length < 3) {
                this.buttons.push({ type: 'URL', text: '', url: '', phone_number: '', coupon_code: '' });
            }
        },

        removeButton(index) {
            this.buttons.splice(index, 1);
        }
    }));
});
</script>
@endsection
