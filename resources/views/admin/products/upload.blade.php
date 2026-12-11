@extends('layouts.admin')

@section('title', 'Bulk Import Products')
@section('header', 'Bulk Import')

@section('content')
<div class="w-full space-y-6 pb-24">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.products.index') }}"
               class="w-10 h-10 rounded-xl bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors flex items-center justify-center shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Import Products</h1>
                <p class="text-sm text-gray-500 mt-0.5">Mass import catalog items, variants, and pricing via CSV files.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="switchTab('general')" id="btn-general"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border bg-gray-900 text-white border-gray-900 shadow-sm">
                General Importer
            </button>
            <button type="button" onclick="switchTab('qikink')" id="btn-qikink"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border bg-white text-gray-600 border-gray-200 hover:bg-gray-50">
                QikInk Feed
            </button>
        </div>
    </div>

    {{-- ===== FULL-WIDTH 12-COL GRID ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Upload Card --}}
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 min-h-[420px]">

                {{-- Form: General --}}
                <div id="tab-general-content" class="space-y-6">
                    <div class="border-b border-gray-100 pb-4">
                        <h3 class="text-base font-bold text-gray-900">Standard CSV Importer</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Imports product names, descriptions, SEO metadata, SKU prices, and attributes.</p>
                    </div>

                    <form action="{{ route('admin.upload.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        <input type="hidden" name="type" value="general">

                        <div class="border-2 border-dashed border-gray-200 rounded-2xl p-12 text-center hover:bg-gray-50/70 hover:border-gray-300 transition-colors cursor-pointer" onclick="document.getElementById('file-general').click()">
                            <input type="file" name="file" id="file-general" class="hidden" accept=".csv" onchange="fileSelected('general')">
                            <div id="msg-general" class="space-y-3">
                                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto text-gray-500">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                </div>
                                <p class="text-sm font-bold text-gray-700">Click to upload or drag & drop CSV</p>
                                <p class="text-[11px] text-gray-400 uppercase font-bold tracking-wider">Master Pattern CSV Only</p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                                Start Import
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Form: QikInk --}}
                <div id="tab-qikink-content" class="hidden space-y-6">
                    <div class="border-b border-gray-100 pb-4">
                        <h3 class="text-base font-bold text-gray-900">QikInk Variant Automator</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Processes QikInk raw product exports and groups them by item name.</p>
                    </div>

                    <form action="{{ route('admin.upload.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        <input type="hidden" name="type" value="qikink">

                        <div class="border-2 border-dashed border-gray-200 rounded-2xl p-12 text-center hover:bg-gray-50/70 hover:border-gray-300 transition-colors cursor-pointer" onclick="document.getElementById('file-qikink').click()">
                            <input type="file" name="file" id="file-qikink" class="hidden" accept=".csv" onchange="fileSelected('qikink')">
                            <div id="msg-qikink" class="space-y-3">
                                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto text-gray-500">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <p class="text-sm font-bold text-gray-700">Click to upload raw QikInk CSV</p>
                                <p class="text-[11px] text-gray-400 uppercase font-bold tracking-wider">Raw Feed Schema</p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                                Process Feed
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        {{-- Sidebar Actions --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h4 class="text-[11px] font-bold uppercase text-gray-400 tracking-wider">Sample Templates</h4>
                <div class="space-y-2.5">
                    <a href="{{ route('admin.upload.sample-general') }}" class="flex items-center justify-between p-3.5 bg-gray-50/70 border border-gray-100 rounded-xl group hover:bg-gray-900 transition-colors">
                        <div class="text-xs group-hover:text-white">
                            <div class="font-bold">General Blueprint</div>
                            <div class="text-[11px] opacity-60">Master format CSV</div>
                        </div>
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </a>
                    <a href="{{ route('admin.upload.sample-qikink') }}" class="flex items-center justify-between p-3.5 bg-gray-50/70 border border-gray-100 rounded-xl group hover:bg-gray-900 transition-colors">
                        <div class="text-xs group-hover:text-white">
                            <div class="font-bold">QikInk Feed Schema</div>
                            <div class="text-[11px] opacity-60">Managed feed format</div>
                        </div>
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </a>
                </div>
            </div>

            <div class="p-5 bg-blue-50/70 border border-blue-100 rounded-2xl space-y-1.5">
                <h4 class="text-xs font-bold text-blue-900 uppercase tracking-wider">Variant Grouping</h4>
                <p class="text-xs text-blue-700 leading-relaxed">
                    Multiple rows sharing the same <strong>Item Name</strong> will automatically be grouped into a single product with multiple SKU variants.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    function switchTab(t) {
        const url = new URL(window.location);
        url.searchParams.set('tab', t);
        window.history.pushState({}, '', url);

        document.getElementById('tab-general-content').classList.toggle('hidden', t !== 'general');
        document.getElementById('tab-qikink-content').classList.toggle('hidden', t !== 'qikink');

        const bg = document.getElementById('btn-general');
        const bq = document.getElementById('btn-qikink');
        const activeCls = "px-4 py-2 rounded-xl text-xs font-bold transition-all border bg-gray-900 text-white border-gray-900 shadow-sm";
        const idleCls = "px-4 py-2 rounded-xl text-xs font-bold transition-all border bg-white text-gray-600 border-gray-200 hover:bg-gray-50";

        if (t === 'general') {
            bg.className = activeCls;
            bq.className = idleCls;
        } else {
            bq.className = activeCls;
            bg.className = idleCls;
        }
    }

    function fileSelected(t) {
        const input = document.getElementById(`file-${t}`);
        const msg = document.getElementById(`msg-${t}`);
        if (input.files.length > 0) {
            msg.innerHTML = `<p class="text-sm font-bold text-emerald-600">Selected: ${input.files[0].name}</p>`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const tab = new URLSearchParams(window.location.search).get('tab');
        if (tab) switchTab(tab);
    });
</script>
@endsection
