@extends('layouts.admin')

@section('title', 'Create Size Chart')
@section('header', 'New Size Chart')

@section('content')
<div class="w-full space-y-6 pb-24">
    <form action="{{ route('admin.size-charts.store') }}" method="POST" id="size-chart-form" class="space-y-6">
        @csrf

        {{-- ===== HEADER ===== --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.size-charts.index') }}"
                   class="w-10 h-10 rounded-xl bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">Create Size Chart</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Define measurement columns and size values for your garments.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.size-charts.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                    Cancel
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    Create Chart
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left: Chart Builder --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <div class="flex flex-wrap justify-between items-center gap-3 border-b border-gray-100 pb-4 mb-6">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Chart Builder</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Configure measurement columns first, then add size rows.</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="addColumn()" class="px-3 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">+ Add Column</button>
                            <button type="button" onclick="addRow()" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">+ Add Size</button>
                        </div>
                    </div>

                    {{-- Measurement Labels --}}
                    <div class="mb-6 p-4 bg-gray-50/70 rounded-xl border border-gray-100">
                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Measurement Columns</label>
                        <div id="column-list" class="flex flex-wrap gap-2">
                            <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-3 py-1.5 shadow-xs">
                                <input type="text" value="Chest" class="col-input text-xs font-bold border-0 p-0 focus:ring-0 w-24 text-gray-900" placeholder="Label" oninput="updateUI()">
                                <button type="button" onclick="this.parentElement.remove(); updateUI();" class="text-rose-500 hover:text-rose-700 font-bold text-sm leading-none">&times;</button>
                            </div>
                        </div>
                    </div>

                    {{-- Values Table --}}
                    <div class="overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="w-full text-left border-collapse" id="values-table">
                            <thead>
                                <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                    <th class="px-4 py-3.5">Size Code</th>
                                    <th class="px-4 py-3.5">Display Name</th>
                                    <th class="actions-head px-4 py-3.5 text-right">Remove</th>
                                </tr>
                            </thead>
                            <tbody id="rows-list" class="divide-y divide-gray-100">
                                <tr class="size-row">
                                    <td class="px-4 py-3">
                                        <select class="sc-code w-full text-xs font-bold border border-gray-200 rounded-lg px-2.5 py-2 bg-white" onchange="syncName(this)">
                                            <option value="">Select</option>
                                            @foreach($sizes as $size)
                                                <option value="{{ $size->code }}" data-name="{{ $size->name }}">{{ $size->code }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" class="sc-name w-full text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-gray-50 text-gray-700" readonly placeholder="Name">
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" onclick="this.closest('tr').remove()" class="text-rose-500 hover:text-rose-700 font-bold text-base">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Right: Settings --}}
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                    <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Chart Settings</h3>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Chart Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="e.g. Mens Cotton Tee">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Unit</label>
                        <select name="unit" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-gray-900">
                            <option value="inches">Inches</option>
                            <option value="cm">CM</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Status</label>
                        <select name="is_active" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-gray-900">
                            <option value="1">Active</option>
                            <option value="0">Draft / Hidden</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Public Notes</label>
                        <textarea name="description" rows="3" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" placeholder="Helpful fit & measurement info for customers..."></textarea>
                    </div>
                </div>

                <div class="bg-blue-50/70 border border-blue-100 rounded-2xl p-5 space-y-2">
                    <h4 class="text-xs font-bold text-blue-900 uppercase tracking-wider">Usage Tip</h4>
                    <p class="text-xs text-blue-700 leading-relaxed">Add all core measurement columns first (e.g. Chest, Length, Shoulder), then add your sizes. The table will automatically expand to match.</p>
                </div>
            </div>
        </div>

        <input type="hidden" name="table_data" id="final-json">
    </form>
</div>

<script>
    const sizes = @json($sizes);

    function updateUI() {
        const cols = Array.from(document.querySelectorAll('.col-input')).map(i => i.value.trim()).filter(v => v);
        const thead = document.querySelector('#values-table thead tr');
        thead.querySelectorAll('.dyn-th').forEach(th => th.remove());
        const actH = thead.querySelector('.actions-head');
        cols.forEach(c => {
            const th = document.createElement('th'); th.className = 'dyn-th px-4 py-3.5 text-center'; th.textContent = c;
            thead.insertBefore(th, actH);
        });

        document.querySelectorAll('.size-row').forEach(row => {
            const existingVals = Array.from(row.querySelectorAll('.sc-val')).map(i => i.value);
            row.querySelectorAll('.dyn-td').forEach(td => td.remove());
            const lastTd = row.lastElementChild;
            cols.forEach((c, idx) => {
                const td = document.createElement('td'); td.className = 'dyn-td px-4 py-3';
                const val = existingVals[idx] !== undefined ? existingVals[idx] : '';
                td.innerHTML = `<input type="number" step="0.1" class="sc-val w-full text-xs text-center border border-gray-200 rounded-lg px-2 py-2" placeholder="0" value="${val}">`;
                row.insertBefore(td, lastTd);
            });
        });
    }

    function addColumn() {
        const wrap = document.getElementById('column-list');
        const div = document.createElement('div');
        div.className = 'flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-3 py-1.5 shadow-xs';
        div.innerHTML = `<input type="text" class="col-input text-xs font-bold border-0 p-0 focus:ring-0 w-24 text-gray-900" placeholder="Label" oninput="updateUI()"><button type="button" onclick="this.parentElement.remove(); updateUI();" class="text-rose-500 hover:text-rose-700 font-bold text-sm leading-none">&times;</button>`;
        wrap.appendChild(div);
    }

    function addRow() {
        const list = document.getElementById('rows-list');
        const tr = document.createElement('tr'); tr.className = 'size-row';
        tr.innerHTML = `
            <td class="px-4 py-3"><select class="sc-code w-full text-xs font-bold border border-gray-200 rounded-lg px-2.5 py-2 bg-white" onchange="syncName(this)"><option value="">Select</option>${sizes.map(s => `<option value="${s.code}" data-name="${s.name}">${s.code}</option>`).join('')}</select></td>
            <td class="px-4 py-3"><input type="text" class="sc-name w-full text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-gray-50 text-gray-700" readonly></td>
            <td class="px-4 py-3 text-right"><button type="button" onclick="this.closest('tr').remove()" class="text-rose-500 hover:text-rose-700 font-bold text-base">&times;</button></td>
        `;
        list.appendChild(tr);
        updateUI();
    }

    function syncName(s) {
        const row = s.closest('tr');
        row.querySelector('.sc-name').value = s.options[s.selectedIndex].dataset.name || '';
    }

    document.getElementById('size-chart-form').onsubmit = () => {
        const headers = Array.from(document.querySelectorAll('.col-input')).map(i => i.value.trim()).filter(v => v);
        const rows = [];
        document.querySelectorAll('.size-row').forEach(tr => {
            const code = tr.querySelector('.sc-code').value;
            if (!code) return;
            const vals = Array.from(tr.querySelectorAll('.sc-val')).map(i => parseFloat(i.value) || 0);
            const m = {}; headers.forEach((h, i) => m[h] = vals[i]);
            rows.push({ size_code: code, size_name: tr.querySelector('.sc-name').value, measurements: m });
        });
        document.getElementById('final-json').value = JSON.stringify({ headers, rows });
    };

    document.addEventListener('DOMContentLoaded', updateUI);
</script>
@endsection
