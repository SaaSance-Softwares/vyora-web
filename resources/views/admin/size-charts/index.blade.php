@extends('layouts.admin')

@section('title', 'Size Charts')
@section('header', 'Size Charts')

@section('content')
<div class="w-full space-y-6">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Size Charts</h1>
            <p class="text-sm text-gray-500 mt-0.5">Define measurement tables and assign them across your product catalog.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.size-charts.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create Size Chart
            </a>
        </div>
    </div>

    {{-- ===== TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Chart Name</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Unit</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Products</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($sizeCharts as $chart)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="py-4 px-4">
                                <div class="text-sm font-bold text-gray-900">{{ $chart->name }}</div>
                                @if($chart->description)
                                    <div class="text-xs text-gray-500 mt-0.5">{{ Str::limit($chart->description, 70) }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-xs font-semibold uppercase text-gray-600">
                                {{ $chart->unit ?? 'inches' }}
                            </td>
                            <td class="py-4 px-4 text-sm font-bold text-gray-900">
                                {{ $chart->products_count }}
                            </td>
                            <td class="py-4 px-4">
                                @if($chart->is_active)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-gray-100 text-gray-600">Inactive</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.size-charts.edit', $chart) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.size-charts.destroy', $chart) }}" method="POST"
                                          class="inline-block" onsubmit="return confirm('Delete this size chart?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-20 text-center">
                                <p class="font-semibold text-gray-500">No size charts found</p>
                                <p class="text-xs text-gray-400 mt-1">Create your first size chart to manage product sizing.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
