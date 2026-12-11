@extends('layouts.admin')

@section('title', 'Product Attributes')
@section('header', 'Product Attributes')

@section('content')
<div class="w-full space-y-6">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Metadata & Attributes</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage product colors, sizes, fits, fabrics, HSN codes, and size charts.</p>
        </div>
    </div>

    {{-- ===== TAB BAR ===== --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="colors">
            <span>Colors</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $colors->count() }}</span>
        </button>
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="sizes">
            <span>Sizes</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $sizes->count() }}</span>
        </button>
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="fit">
            <span>Fit</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $fits->count() }}</span>
        </button>
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="fabric">
            <span>Fabric</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $fabrics->count() }}</span>
        </button>
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="hsn">
            <span>HSN Types</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $types->count() }}</span>
        </button>
        <button type="button" class="tab-button inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border" data-tab="size-chart">
            <span>Size Charts</span>
            <span class="tab-count px-1.5 py-0.5 rounded-md text-[10px]">{{ $sizeCharts->count() }}</span>
        </button>
    </div>

    <!-- Colors Section -->
    <div id="tab-colors" class="tab-content grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-4" id="color-form-title">Add New Color</h3>
                <form id="form-colors" action="{{ route('admin.attributes.colors.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Color Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Hex Code</label>
                        <input type="text" name="hex_code" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="#000000">
                    </div>
                    <button type="submit" id="btn-save-colors" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Color</button>
                    <button type="button" id="btn-cancel-colors" onclick="cancelEditColor()" class="hidden w-full px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                </form>
            </div>
        </div>
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                    <h3 class="text-sm font-bold text-gray-900">Colors ({{ $colors->count() }})</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="openImportModal('colors')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Import</button>
                        <a href="{{ route('admin.attributes.export', 'colors') }}" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Export</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Hex</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($colors as $color)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-6 h-6 rounded-lg shadow-xs border border-gray-200 shrink-0" style="background-color: {{ $color->hex_code }}"></div>
                                            <span class="text-sm font-bold text-gray-900">{{ $color->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-gray-500 font-mono">{{ $color->hex_code }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="editColor('{{ route('admin.attributes.colors.update', $color->id) }}', '{{ addslashes($color->name) }}', '{{ $color->hex_code }}')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Edit</button>
                                            <form action="{{ route('admin.attributes.colors.destroy', $color) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors" onclick="return confirm('Delete color?')">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-12 text-center text-sm text-gray-400">No colors added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sizes Section -->
    <div id="tab-sizes" class="tab-content hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-4" id="size-form-title">Add New Size</h3>
                <form id="form-sizes" action="{{ route('admin.attributes.sizes.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                            Size Display Name
                            <span title="This is what customer will see" class="cursor-help text-gray-500 bg-gray-100 rounded-full w-4 h-4 inline-flex items-center justify-center text-[10px] font-bold">?</span>
                        </label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Code</label>
                        <input type="text" name="code" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="XL">
                    </div>
                    <button type="submit" id="btn-save-sizes" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Size</button>
                    <button type="button" id="btn-cancel-sizes" onclick="cancelEditSize()" class="hidden w-full px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                </form>
            </div>
        </div>
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                    <h3 class="text-sm font-bold text-gray-900">Sizes ({{ $sizes->count() }})</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="openImportModal('sizes')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Import</button>
                        <a href="{{ route('admin.attributes.export', 'sizes') }}" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Export</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Size Display Name</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Code</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($sizes as $size)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-3.5 px-4 text-sm font-bold text-gray-900">{{ $size->name }}</td>
                                    <td class="py-3.5 px-4 text-xs text-gray-500 font-mono">{{ $size->code }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="editSize('{{ route('admin.attributes.sizes.update', $size->id) }}', '{{ addslashes($size->name) }}', '{{ addslashes($size->code) }}')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Edit</button>
                                            <form action="{{ route('admin.attributes.sizes.destroy', $size) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors" onclick="return confirm('Delete size?')">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-12 text-center text-sm text-gray-400">No sizes added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Fits Section -->
    <div id="tab-fit" class="tab-content hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-4" id="fit-form-title">Add New Fit</h3>
                <form id="form-fits" action="{{ route('admin.attributes.fits.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Fit Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <button type="submit" id="btn-save-fits" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Fit</button>
                    <button type="button" id="btn-cancel-fits" onclick="cancelEditFit()" class="hidden w-full px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                </form>
            </div>
        </div>
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                    <h3 class="text-sm font-bold text-gray-900">Fits ({{ $fits->count() }})</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="openImportModal('fits')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Import</button>
                        <a href="{{ route('admin.attributes.export', 'fits') }}" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Export</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Fit Name</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($fits as $fit)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-3.5 px-4 text-sm font-bold text-gray-900">{{ $fit->name }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="editFit('{{ route('admin.attributes.fits.update', $fit->id) }}', '{{ addslashes($fit->name) }}')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Edit</button>
                                            <form action="{{ route('admin.attributes.fits.destroy', $fit) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors" onclick="return confirm('Delete fit?')">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="py-12 text-center text-sm text-gray-400">No fits added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Fabrics Section -->
    <div id="tab-fabric" class="tab-content hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-4" id="fabric-form-title">Add New Fabric</h3>
                <form id="form-fabrics" action="{{ route('admin.attributes.fabrics.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Fabric Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <button type="submit" id="btn-save-fabrics" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Fabric</button>
                    <button type="button" id="btn-cancel-fabrics" onclick="cancelEditFabric()" class="hidden w-full px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                </form>
            </div>
        </div>
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                    <h3 class="text-sm font-bold text-gray-900">Fabrics ({{ $fabrics->count() }})</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="openImportModal('fabrics')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Import</button>
                        <a href="{{ route('admin.attributes.export', 'fabrics') }}" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Export</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Fabric Name</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($fabrics as $fabric)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-3.5 px-4 text-sm font-bold text-gray-900">{{ $fabric->name }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="editFabric('{{ route('admin.attributes.fabrics.update', $fabric->id) }}', '{{ addslashes($fabric->name) }}')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Edit</button>
                                            <form action="{{ route('admin.attributes.fabrics.destroy', $fabric) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors" onclick="return confirm('Delete fabric?')">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="py-12 text-center text-sm text-gray-400">No fabrics added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- HSN Section -->
    <div id="tab-hsn" class="tab-content hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-4">Add Product Type (HSN)</h3>
                <form id="form-types" action="{{ route('admin.attributes.types.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Type Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">HSN Code</label>
                        <input type="text" name="hsn_code" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-gray-900">
                    </div>
                    <button type="submit" id="btn-save-types" class="w-full px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Type</button>
                    <button type="button" id="btn-cancel-types" onclick="cancelEditType()" class="hidden w-full px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                </form>
            </div>
        </div>
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                    <h3 class="text-sm font-bold text-gray-900">HSN Types ({{ $types->count() }})</h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="openImportModal('hsn')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Import</button>
                        <a href="{{ route('admin.attributes.export', 'hsn') }}" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Export</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70">
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Type Name</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">HSN Code</th>
                                <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($types as $type)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-3.5 px-4 text-sm font-bold text-gray-900">{{ $type->name }}</td>
                                    <td class="py-3.5 px-4 text-xs font-mono text-gray-500">{{ $type->hsn_code }}</td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="editType('{{ route('admin.attributes.types.update', $type->id) }}', '{{ addslashes($type->name) }}', '{{ addslashes($type->hsn_code) }}')" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Edit</button>
                                            <form action="{{ route('admin.attributes.types.destroy', $type) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors" onclick="return confirm('Delete type?')">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-12 text-center text-sm text-gray-400">No HSN types added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Size Chart Section -->
    <div id="tab-size-chart" class="tab-content hidden">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                <h3 class="text-sm font-bold text-gray-900">Size Charts ({{ $sizeCharts->count() }})</h3>
                <a href="{{ route('admin.size-charts.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Chart
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Title</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Assignments</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($sizeCharts as $chart)
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="py-4 px-4 text-sm font-bold text-gray-900">{{ $chart->name }}</td>
                                <td class="py-4 px-4 text-xs text-gray-600 font-semibold">{{ $chart->products_count }} Products</td>
                                <td class="py-4 px-4">
                                    @if($chart->is_active)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">Active</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-600">Draft</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.size-charts.edit', $chart) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-12 text-center text-sm text-gray-400">No size charts created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div id="import-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xl w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-gray-900" id="import-modal-title">Import Data</h3>
            <button type="button" onclick="closeImportModal()" class="text-gray-400 hover:text-gray-900">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="import-form" action="" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Select CSV or Excel File</label>
                <input type="file" name="file" accept=".csv, .xlsx, .xls" required class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
            </div>
            <div class="mb-6 flex justify-between items-center text-xs">
                <span class="text-gray-500">Need a template?</span>
                <a id="import-sample-link" href="#" class="text-indigo-600 font-bold hover:underline">Download Sample</a>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black">Upload & Import</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        function activateTab(tabName) {
            tabButtons.forEach(btn => {
                const isActive = btn.dataset.tab === tabName;
                const badge = btn.querySelector('.tab-count');
                if (isActive) {
                    btn.classList.add('bg-gray-900', 'text-white', 'border-gray-900', 'shadow-sm');
                    btn.classList.remove('bg-white', 'text-gray-600', 'border-gray-200', 'hover:bg-gray-50');
                    if (badge) {
                        badge.classList.add('bg-white/20', 'text-white');
                        badge.classList.remove('bg-gray-100', 'text-gray-600');
                    }
                } else {
                    btn.classList.remove('bg-gray-900', 'text-white', 'border-gray-900', 'shadow-sm');
                    btn.classList.add('bg-white', 'text-gray-600', 'border-gray-200', 'hover:bg-gray-50');
                    if (badge) {
                        badge.classList.remove('bg-white/20', 'text-white');
                        badge.classList.add('bg-gray-100', 'text-gray-600');
                    }
                }
            });
            tabContents.forEach(c => c.classList.toggle('hidden', c.id !== `tab-${tabName}`));
            window.location.hash = tabName;
        }

        tabButtons.forEach(b => b.addEventListener('click', () => activateTab(b.dataset.tab)));

        let initialTab = window.location.hash.replace('#', '');
        if (!['colors', 'sizes', 'fit', 'fabric', 'hsn', 'size-chart'].includes(initialTab)) {
            initialTab = 'colors';
        }
        activateTab(initialTab);
    });

    function openImportModal(type) {
        document.getElementById('import-modal').classList.remove('hidden');
        const importUrlBase = "{{ route('admin.attributes.import', 'PLACEHOLDER') }}";
        const sampleUrlBase = "{{ route('admin.attributes.sample', 'PLACEHOLDER') }}";
        document.getElementById('import-form').action = importUrlBase.replace('PLACEHOLDER', type);
        document.getElementById('import-sample-link').href = sampleUrlBase.replace('PLACEHOLDER', type);
        document.getElementById('import-modal-title').innerText = `Import ${type.toUpperCase()}`;
    }

    function closeImportModal() {
        document.getElementById('import-modal').classList.add('hidden');
        document.getElementById('import-form').reset();
    }

    function editColor(url, name, hex) {
        const form = document.getElementById('form-colors');
        form.action = url;
        if (!form.querySelector('input[name="_method"]')) {
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; form.appendChild(m);
        }
        form.querySelector('input[name="name"]').value = name;
        form.querySelector('input[name="hex_code"]').value = hex;
        document.getElementById('btn-save-colors').innerText = 'Update Color';
        document.getElementById('btn-cancel-colors').classList.remove('hidden');
    }

    function cancelEditColor() {
        const form = document.getElementById('form-colors');
        form.action = "{{ route('admin.attributes.colors.store') }}";
        const m = form.querySelector('input[name="_method"]'); if (m) m.remove();
        form.reset();
        document.getElementById('btn-save-colors').innerText = 'Save Color';
        document.getElementById('btn-cancel-colors').classList.add('hidden');
    }

    function editSize(url, name, code) {
        const form = document.getElementById('form-sizes');
        form.action = url;
        if (!form.querySelector('input[name="_method"]')) {
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; form.appendChild(m);
        }
        form.querySelector('input[name="name"]').value = name;
        form.querySelector('input[name="code"]').value = code;
        document.getElementById('btn-save-sizes').innerText = 'Update Size';
        document.getElementById('btn-cancel-sizes').classList.remove('hidden');
    }

    function cancelEditSize() {
        const form = document.getElementById('form-sizes');
        form.action = "{{ route('admin.attributes.sizes.store') }}";
        const m = form.querySelector('input[name="_method"]');
        if (m) m.remove();
        form.querySelector('input[name="name"]').value = '';
        form.querySelector('input[name="code"]').value = '';
        document.getElementById('btn-save-sizes').innerText = 'Save Size';
        document.getElementById('btn-cancel-sizes').classList.add('hidden');
    }

    function editFit(url, name) {
        const form = document.getElementById('form-fits');
        form.action = url;
        if (!form.querySelector('input[name="_method"]')) {
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; form.appendChild(m);
        }
        form.querySelector('input[name="name"]').value = name;
        document.getElementById('btn-save-fits').innerText = 'Update Fit';
        document.getElementById('btn-cancel-fits').classList.remove('hidden');
    }

    function cancelEditFit() {
        const form = document.getElementById('form-fits');
        form.action = "{{ route('admin.attributes.fits.store') }}";
        const m = form.querySelector('input[name="_method"]');
        if (m) m.remove();
        form.querySelector('input[name="name"]').value = '';
        document.getElementById('btn-save-fits').innerText = 'Save Fit';
        document.getElementById('btn-cancel-fits').classList.add('hidden');
    }

    function editFabric(url, name) {
        const form = document.getElementById('form-fabrics');
        form.action = url;
        if (!form.querySelector('input[name="_method"]')) {
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; form.appendChild(m);
        }
        form.querySelector('input[name="name"]').value = name;
        document.getElementById('btn-save-fabrics').innerText = 'Update Fabric';
        document.getElementById('btn-cancel-fabrics').classList.remove('hidden');
    }

    function cancelEditFabric() {
        const form = document.getElementById('form-fabrics');
        form.action = "{{ route('admin.attributes.fabrics.store') }}";
        const m = form.querySelector('input[name="_method"]');
        if (m) m.remove();
        form.querySelector('input[name="name"]').value = '';
        document.getElementById('btn-save-fabrics').innerText = 'Save Fabric';
        document.getElementById('btn-cancel-fabrics').classList.add('hidden');
    }

    function editType(url, name, hsn) {
        const form = document.getElementById('form-types');
        form.action = url;
        if (!form.querySelector('input[name="_method"]')) {
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; form.appendChild(m);
        }
        form.querySelector('input[name="name"]').value = name;
        form.querySelector('input[name="hsn_code"]').value = hsn;
        document.getElementById('btn-save-types').innerText = 'Update Type';
        document.getElementById('btn-cancel-types').classList.remove('hidden');
    }

    function cancelEditType() {
        const form = document.getElementById('form-types');
        form.action = "{{ route('admin.attributes.types.store') }}";
        const m = form.querySelector('input[name="_method"]');
        if (m) m.remove();
        form.querySelector('input[name="name"]').value = '';
        form.querySelector('input[name="hsn_code"]').value = '';
        document.getElementById('btn-save-types').innerText = 'Save Type';
        document.getElementById('btn-cancel-types').classList.add('hidden');
    }
</script>
@endpush
@endsection
