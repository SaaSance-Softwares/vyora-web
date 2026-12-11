@extends('layouts.admin')

@section('header', 'Short PDP Policies')

@section('content')
<div class="w-full space-y-6 pb-12">
    <form id="policy-form" action="{{ route('admin.online-store.policy-settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Short PDP Policies</h1>
                <p class="text-sm text-gray-500 mt-0.5">Configure global shipping charges, return/exchange rules, and custom policy blocks shown on all product pages.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Save All Policies</span>
                </button>
            </div>
        </div>

        {{-- Info Banner --}}
        <div class="bg-blue-50/80 border border-blue-200 text-blue-900 rounded-2xl p-4 flex items-start gap-3 text-xs">
            <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="leading-relaxed"><strong>Note:</strong> These short policies are displayed directly on the Product Display Page (PDP) and apply globally across all products.</p>
        </div>

        {{-- Shipping & Logistics Charges --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                <h2 class="text-base font-bold text-gray-900">Shipping &amp; Logistics Charges</h2>
                <p class="text-xs text-gray-500 mt-0.5">Short charge labels shown in the PDP delivery &amp; payment summary.</p>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="cod_charges" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">COD Charges</label>
                    <input id="cod_charges" type="text" name="cod_charges" value="{{ old('cod_charges', $settings['cod_charges']) }}" placeholder="e.g. ₹50"
                           class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label for="prepaid_charges" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Prepaid Charges</label>
                    <input id="prepaid_charges" type="text" name="prepaid_charges" value="{{ old('prepaid_charges', $settings['prepaid_charges']) }}" placeholder="e.g. Free"
                           class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
            </div>
        </div>

        {{-- Main Policies --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Returns Policy --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                    <h2 class="text-base font-bold text-gray-900">Returns Policy</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Eligibility window and return conditions.</p>
                </div>
                <div class="p-6 flex-1 flex flex-col">
                    <div class="rounded-xl border border-gray-200 overflow-hidden flex-1 flex flex-col">
                        <div id="return-policy-editor" class="flex-1 min-h-[240px] bg-white">
                            {!! $settings['return_policy'] !!}
                        </div>
                    </div>
                    <textarea name="return_policy" class="hidden">{{ $settings['return_policy'] }}</textarea>
                </div>
            </div>

            {{-- Exchange Policy --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                    <h2 class="text-base font-bold text-gray-900">Exchange Policy</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Size or item exchange guidelines.</p>
                </div>
                <div class="p-6 flex-1 flex flex-col">
                    <div class="rounded-xl border border-gray-200 overflow-hidden flex-1 flex flex-col">
                        <div id="exchange-policy-editor" class="flex-1 min-h-[240px] bg-white">
                            {!! $settings['exchange_policy'] !!}
                        </div>
                    </div>
                    <textarea name="exchange_policy" class="hidden">{{ $settings['exchange_policy'] }}</textarea>
                </div>
            </div>

            {{-- Refund Method --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70">
                    <h2 class="text-base font-bold text-gray-900">Refund Method</h2>
                    <p class="text-xs text-gray-500 mt-0.5">How and when refunds are credited.</p>
                </div>
                <div class="p-6 flex-1 flex flex-col">
                    <div class="rounded-xl border border-gray-200 overflow-hidden flex-1 flex flex-col">
                        <div id="refund-method-editor" class="flex-1 min-h-[240px] bg-white">
                            {!! $settings['refund_method'] !!}
                        </div>
                    </div>
                    <textarea name="refund_method" class="hidden">{{ $settings['refund_method'] }}</textarea>
                </div>
            </div>

            {{-- Custom Sections --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Custom Sections</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Additional policy blocks rendered below standard policies.</p>
                    </div>
                    <button type="button" id="add-section-btn"
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Add Block</span>
                    </button>
                </div>
                <div class="p-6 flex-1">
                    <div id="extra-sections-container" class="space-y-4"></div>
                    <div id="extra-sections-empty" class="py-12 text-center border border-dashed border-gray-200 rounded-xl text-xs text-gray-400">
                        No custom policy blocks added yet. Click <strong>Add Block</strong> to create one.
                    </div>
                    <input type="hidden" name="extra_sections" id="extra-sections-input" value="{{ $settings['extra_sections'] ?? '[]' }}">
                </div>
            </div>
        </div>

        {{-- Save Footer --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm px-6 py-4 flex items-center justify-between gap-4">
            <p class="text-xs text-gray-500">Changes update the PDP policy drawer across your storefront immediately.</p>
            <button type="submit"
                    class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                Save All Policies
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow { border: 0 !important; border-bottom: 1px solid #e5e7eb !important; background: #f9fafb; }
    .ql-container.ql-snow { border: 0 !important; font-family: inherit; font-size: 0.875rem; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var toolbar = [['bold', 'italic'], [{'list': 'ordered'}, {'list': 'bullet'}], ['clean']];
        var qReturn = new Quill('#return-policy-editor', { theme: 'snow', modules: { toolbar: toolbar } });
        var qExchange = new Quill('#exchange-policy-editor', { theme: 'snow', modules: { toolbar: toolbar } });
        var qRefund = new Quill('#refund-method-editor', { theme: 'snow', modules: { toolbar: toolbar } });

        var rIn = document.querySelector('textarea[name="return_policy"]');
        var eIn = document.querySelector('textarea[name="exchange_policy"]');
        var fIn = document.querySelector('textarea[name="refund_method"]');

        qReturn.on('text-change', () => rIn.value = qReturn.root.innerHTML);
        qExchange.on('text-change', () => eIn.value = qExchange.root.innerHTML);
        qRefund.on('text-change', () => fIn.value = qRefund.root.innerHTML);

        var container = document.getElementById('extra-sections-container');
        var emptyState = document.getElementById('extra-sections-empty');
        var jsonIn = document.getElementById('extra-sections-input');
        var idx = 0;
        var qMap = {};

        function syncEmptyState() {
            emptyState.classList.toggle('hidden', container.children.length > 0);
        }

        function addBlock(h, c) {
            var i = idx++;
            var d = document.createElement('div');
            d.className = 'p-4 bg-gray-50/70 rounded-xl border border-gray-200 space-y-3';
            d.dataset.blockId = String(i);
            d.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <input type="text" placeholder="Section Heading" class="b-heading w-full px-3 py-2 border border-gray-200 bg-white rounded-xl text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    <button type="button" class="remove-block-btn px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors shrink-0">Remove</button>
                </div>
                <div class="rounded-xl border border-gray-200 overflow-hidden bg-white">
                    <div id="ed-${i}" class="min-h-[100px]">${c || ''}</div>
                </div>
            `;
            d.querySelector('.b-heading').value = h || '';
            d.querySelector('.remove-block-btn').addEventListener('click', function () {
                d.remove();
                delete qMap[i];
                syncEmptyState();
            });
            container.appendChild(d);
            qMap[i] = new Quill(`#ed-${i}`, { theme: 'snow', modules: { toolbar: toolbar } });
            syncEmptyState();
        }

        try {
            JSON.parse(jsonIn.value || '[]').forEach(s => addBlock(s.heading, s.content));
        } catch (e) {
            syncEmptyState();
        }
        syncEmptyState();

        document.getElementById('add-section-btn').onclick = () => addBlock('', '');
        document.getElementById('policy-form').onsubmit = () => {
            var res = [];
            container.querySelectorAll('[data-block-id]').forEach((row) => {
                var id = row.dataset.blockId;
                var h = row.querySelector('.b-heading').value;
                var c = qMap[id] ? qMap[id].root.innerHTML : '';
                if (h || c) res.push({ heading: h, content: c });
            });
            jsonIn.value = JSON.stringify(res);
        };
    });
</script>
@endpush
