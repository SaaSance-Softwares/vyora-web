@extends('layouts.admin')

@section('header', 'Categories')

@section('content')
<div class="w-full space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Category Hierarchy</h1>
            <p class="text-sm text-gray-500 mt-0.5">Organize nested store categories and drag to reorder navigation.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <span>+</span> New Category
            </a>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Categories</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Active</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['active']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Root Items</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($stats['root']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Tree View -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="mb-4 border-b border-gray-100 pb-4 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-900">Structure Visualization</h3>
            <span class="text-xs text-gray-500 font-medium">Drag to reorder hierarchy</span>
        </div>

        <ul class="space-y-3 sortable-list" id="root-categories" data-parent-id="">
            @foreach($categories as $category)
                @include('admin.categories.item', ['category' => $category, 'level' => 0])
            @endforeach
        </ul>

        @if($categories->isEmpty())
            <div class="py-20 text-center text-sm font-semibold text-gray-500">No categories defined yet.</div>
        @endif
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        function initSortable() {
            var nestedSortables = [].slice.call(document.querySelectorAll('.sortable-list'));
            for (var i = 0; i < nestedSortables.length; i++) {
                new Sortable(nestedSortables[i], {
                    group: 'nested',
                    animation: 250,
                    handle: '.drag-handle',
                    onEnd: function () {
                        saveOrder();
                    }
                });
            }
        }

        initSortable();

        function getOrder(rootElement) {
            let result = [];
            Array.from(rootElement.children).forEach(li => {
                if (li.tagName === 'LI') {
                    let item = { id: li.dataset.id };
                    let childUl = li.querySelector('ul.sortable-list');
                    if (childUl) item.children = getOrder(childUl);
                    result.push(item);
                }
            });
            return result;
        }

        function saveOrder() {
            const order = getOrder(document.getElementById('root-categories'));
            fetch('{{ route('admin.categories.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ categories: order })
            });
        }
    });
</script>
@endpush
@endsection