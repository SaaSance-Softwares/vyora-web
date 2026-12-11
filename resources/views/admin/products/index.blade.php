@extends('layouts.admin')

@section('title', 'Product Catalog')
@section('header', 'Products')

@section('content')
<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Product Catalog</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage products, SKU pricing, inventory levels, and bulk catalog updates.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="openBulkUpdateModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Bulk Update
            </button>
            <a href="{{ route('admin.products.export') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export CSV
            </a>
            <a href="{{ route('admin.products.export.zoho') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl text-xs font-bold hover:bg-blue-100 transition-colors shadow-sm">
                Zoho Books
            </a>
            <a href="{{ route('admin.upload') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                Bulk Upload
            </a>
            <a href="{{ route('admin.products.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Product
            </a>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Products</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['total']) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">{{ number_format($stats['draft'] ?? 0) }} in draft</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Active Listings</p>
                <p class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['active']) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">Live on storefront</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Low Stock SKUs</p>
                <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($stats['low_stock']) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">1 to 5 units remaining</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Out of Stock SKUs</p>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ number_format($stats['out_of_stock']) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Requires restock</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== STATUS TABS ===== --}}
    @php
        $tabs = [
            'all'          => ['label' => 'All Products', 'dot' => 'bg-gray-900',    'count' => $stats['all'] ?? $stats['total']],
            'active'       => ['label' => 'Active',       'dot' => 'bg-emerald-500', 'count' => $stats['active']],
            'draft'        => ['label' => 'Draft',        'dot' => 'bg-gray-400',    'count' => $stats['draft'] ?? 0],
            'low_stock'    => ['label' => 'Low Stock',    'dot' => 'bg-amber-500',   'count' => $stats['low_stock_products'] ?? 0],
            'out_of_stock' => ['label' => 'Out of Stock', 'dot' => 'bg-rose-500',    'count' => $stats['out_of_stock_products'] ?? 0],
        ];
        $activeStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($tabs as $key => $cfg)
            @php $isActive = $activeStatus === $key; @endphp
            <a href="{{ route('admin.products.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border {{ $isActive ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $cfg['dot'] }}"></span>
                <span>{{ $cfg['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $cfg['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ===== SEARCH & FILTER BAR ===== --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-7 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by product name, slug, or SKU code..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            <div class="md:col-span-3">
                <select name="category_id" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center justify-end gap-2">
                @if(request('search') || request('category_id'))
                    <a href="{{ route('admin.products.index', ['status' => $activeStatus]) }}"
                       class="px-4 py-2.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-200 transition-colors">
                        Reset
                    </a>
                @endif
                <button type="submit" class="w-full md:w-auto px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">
                    Filter
                </button>
            </div>
        </div>
    </form>

    {{-- ===== PRODUCTS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 w-10">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        </th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Price & SKUs</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Inventory</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Performance</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($products as $product)
                        @php
                            $totalStock = $product->skus->sum('stock');
                            $skuCount = $product->skus->count();
                            $minPrice = $product->skus->min('price');
                            $maxPrice = $product->skus->max('price');
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            <td class="py-4 px-4">
                                <input type="checkbox" class="product-checkbox rounded border-gray-300 text-gray-900 focus:ring-gray-900" value="{{ $product->id }}">
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-13 bg-gray-100 rounded-xl overflow-hidden border border-gray-100 shrink-0">
                                        @if($product->preview_image)
                                            <img src="{{ $product->image_url }}" class="w-full h-full object-cover" alt="{{ $product->name }}">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-bold text-sm text-gray-900 hover:text-indigo-600 transition-colors block truncate max-w-[240px]">
                                            {{ $product->name }}
                                        </a>
                                        <div class="text-[11px] font-mono text-gray-400 truncate max-w-[240px]">{{ $product->slug }}</div>
                                        @if($product->categories->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach($product->categories->take(2) as $cat)
                                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-semibold">{{ $cat->name }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                @if($skuCount > 0)
                                    <div class="text-sm font-black text-gray-900">
                                        @if($minPrice == $maxPrice)
                                            ₹{{ number_format($minPrice, 0) }}
                                        @else
                                            ₹{{ number_format($minPrice, 0) }} – ₹{{ number_format($maxPrice, 0) }}
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">{{ $skuCount }} {{ Str::plural('variant', $skuCount) }}</div>
                                @else
                                    <span class="text-xs text-gray-400">No SKUs</span>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-sm font-bold {{ $totalStock === 0 ? 'text-rose-600' : ($totalStock <= 5 ? 'text-amber-600' : 'text-gray-900') }}">
                                    {{ number_format($totalStock) }} units
                                </div>
                                <div class="text-[11px] text-gray-400 mt-0.5">
                                    {{ $totalStock === 0 ? 'Out of stock' : ($totalStock <= 5 ? 'Low stock' : 'In stock') }}
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-xs font-semibold text-gray-800">{{ number_format($product->purchase_count) }} orders</div>
                                <div class="text-[11px] text-gray-400 mt-0.5">{{ number_format($product->view_count) }} views</div>
                            </td>

                            <td class="py-4 px-4">
                                @if($product->is_active)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-600">Draft</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="openRow = (openRow === {{ $product->id }} ? null : {{ $product->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        <span x-text="openRow === {{ $product->id }} ? 'Hide' : 'SKUs'"></span>
                                    </button>
                                    <a href="{{ route('admin.products.analytics', $product) }}"
                                       class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                        Analytics
                                    </a>
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Edit
                                    </a>
                                    @if($product->purchase_count === 0)
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Delete this product?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- ===== EXPANDABLE SKU PREVIEW ROW ===== --}}
                        <tr x-show="openRow === {{ $product->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="7" class="p-5">
                                <div class="bg-white border border-gray-200 rounded-xl p-4">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">SKU Variants ({{ $skuCount }})</h4>
                                    @if($skuCount > 0)
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                            @foreach($product->skus as $sku)
                                                <div class="p-3 rounded-lg border border-gray-100 bg-gray-50/60 flex items-center justify-between text-xs">
                                                    <div>
                                                        <div class="font-mono font-bold text-gray-900">{{ $sku->code }}</div>
                                                        <div class="text-gray-500 mt-0.5">Stock: <span class="font-semibold {{ $sku->stock == 0 ? 'text-rose-600' : 'text-gray-800' }}">{{ $sku->stock }}</span></div>
                                                    </div>
                                                    <div class="font-black text-gray-900">₹{{ number_format($sku->price, 2) }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-gray-400">No SKU variants configured yet.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <p class="font-semibold text-gray-500">No products found matching your filters</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.products.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Bulk Update Modal -->
<div id="bulkUpdateModal" class="fixed inset-0 bg-black/50 backdrop-blur-xs hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
            <h3 class="text-base font-bold text-gray-900">Bulk Update <span id="bulk-selected-count" class="text-white ml-1.5 bg-gray-900 px-2 py-0.5 rounded-md text-xs">0</span></h3>
            <button type="button" onclick="closeBulkUpdateModal()" class="text-gray-400 hover:text-gray-900">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-6 overflow-y-auto flex-1">
            <form id="bulk-update-form" action="{{ route('admin.products.bulk-update') }}" method="POST">
                @csrf
                <input type="hidden" name="product_ids" id="bulk-product-ids">

                <div class="text-xs text-blue-800 mb-6 bg-blue-50 p-3.5 rounded-xl border border-blue-100 font-medium">
                    Leave fields blank (or "Leave Unchanged") to keep the original values for the selected products.
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Size Chart</label>
                        <select name="size_chart_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($sizeCharts as $sc)
                                <option value="{{ $sc->id }}">{{ $sc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Fit</label>
                        <select name="fit_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($fits as $fit)
                                <option value="{{ $fit->id }}">{{ $fit->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Fabric</label>
                        <select name="fabric_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($fabrics as $fabric)
                                <option value="{{ $fabric->id }}">{{ $fabric->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Product Type</label>
                        <select name="product_type_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($productTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Delivery Timeline</label>
                        <select name="delivery_timeline_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($deliveryTimelines as $dt)
                                <option value="{{ $dt->id }}">{{ $dt->name }} ({{ $dt->min_days }}-{{ $dt->max_days }} days)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Tax Class</label>
                        <select name="tax_class" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="">Leave Unchanged</option>
                            @foreach($taxes as $tax)
                                <option value="{{ $tax['id'] }}">{{ $tax['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Active Status</label>
                        <select name="is_active" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="leave">Leave Unchanged</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">On Sale</label>
                        <select name="on_sale" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                            <option value="leave">Leave Unchanged</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    @if($qikinkEnabled)
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">QikInk Fulfillment</label>
                            <select name="use_qikink" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-gray-900 bg-white">
                                <option value="leave">Leave Unchanged</option>
                                <option value="1">Yes (Process via QikInk)</option>
                                <option value="0">No (Manual)</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="mt-6 border-t border-gray-100 pt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Categories (Multiple)</label>
                        <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl p-3 space-y-2 bg-gray-50/70">
                            @foreach($categories as $cat)
                                <div class="category-group">
                                    <label class="flex items-center">
                                        <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="cat-checkbox h-4 w-4 text-gray-900 focus:ring-gray-900 border-gray-300 rounded">
                                        <span class="ml-2 text-xs text-gray-900 font-bold uppercase">{{ $cat->name }}</span>
                                    </label>
                                    @if($cat->children->isNotEmpty())
                                        <div class="ml-6 mt-1 space-y-1.5 border-l-2 border-gray-200 pl-3">
                                            @foreach($cat->children as $child)
                                                <div class="category-group">
                                                    <label class="flex items-center">
                                                        <input type="checkbox" name="categories[]" value="{{ $child->id }}" class="cat-checkbox h-4 w-4 text-gray-900 focus:ring-gray-900 border-gray-300 rounded">
                                                        <span class="ml-2 text-xs text-gray-800 font-medium">{{ $child->name }}</span>
                                                    </label>
                                                    @if($child->children->isNotEmpty())
                                                        <div class="ml-6 mt-1 space-y-1 border-l-2 border-gray-200 pl-3">
                                                            @foreach($child->children as $grandchild)
                                                                <label class="flex items-center">
                                                                    <input type="checkbox" name="categories[]" value="{{ $grandchild->id }}" class="cat-checkbox h-4 w-4 text-gray-900 focus:ring-gray-900 border-gray-300 rounded">
                                                                    <span class="ml-2 text-xs text-gray-700">{{ $grandchild->name }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Collections (Multiple)</label>
                        <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl p-3 space-y-2 bg-gray-50/70">
                            @foreach($collections as $col)
                                <label class="flex items-center">
                                    <input type="checkbox" name="collections[]" value="{{ $col->id }}" class="h-4 w-4 text-gray-900 focus:ring-gray-900 border-gray-300 rounded">
                                    <span class="ml-2 text-xs text-gray-900 font-medium">{{ $col->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-6 border-t border-gray-100 pt-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Return & Exchange</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50/70 border border-gray-200 rounded-xl p-4 space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Is Returnable?</label>
                                <select name="is_returnable" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
                                    <option value="leave">Leave Unchanged</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Days</label>
                                <input type="number" name="return_days" min="0" placeholder="e.g. 7 (Leave blank to keep)" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
                            </div>
                        </div>

                        <div class="bg-gray-50/70 border border-gray-200 rounded-xl p-4 space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Is Exchangeable?</label>
                                <select name="is_exchangeable" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
                                    <option value="leave">Leave Unchanged</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Exchange Days</label>
                                <input type="number" name="exchange_days" min="0" placeholder="e.g. 7 (Leave blank to keep)" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-end gap-2">
            <button type="button" onclick="closeBulkUpdateModal()" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition-colors">Cancel</button>
            <button type="button" onclick="submitBulkUpdate()" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Apply Bulk Update</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.product-checkbox');

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
            });
        }
    });

    function getSelectedProductIds() {
        const checkboxes = document.querySelectorAll('.product-checkbox:checked');
        const ids = [];
        checkboxes.forEach(cb => ids.push(cb.value));
        return ids;
    }

    function openBulkUpdateModal() {
        const ids = getSelectedProductIds();
        if (ids.length === 0) {
            alert('Please select at least one product to update.');
            return;
        }
        document.getElementById('bulk-product-ids').value = ids.join(',');
        document.getElementById('bulk-selected-count').innerText = ids.length;
        document.getElementById('bulkUpdateModal').classList.remove('hidden');
    }

    function closeBulkUpdateModal() {
        document.getElementById('bulkUpdateModal').classList.add('hidden');
    }

    function submitBulkUpdate() {
        document.getElementById('bulk-update-form').submit();
    }
</script>
@endsection
