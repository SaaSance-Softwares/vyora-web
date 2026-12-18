@extends('layouts.admin')

@section('header', 'Edit Size Chart')

@section('content')
<div class="w-full space-y-6 pb-24">
    <form action="{{ route('admin.size-charts.update', $sizeChart) }}" method="POST" id="size-chart-form" class="space-y-6">
        @csrf
        @method('PUT')
        
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Edit Size Chart: {{ $sizeChart->name }}</h1>
                <p class="text-sm text-gray-500 mt-0.5">Modify measurement columns, size rows, and chart metadata.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.size-charts.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">Cancel</a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">Update Chart</button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Table Builder -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <div class="flex justify-between items-center border-b border-gray-100 pb-4 mb-6">
                        <h3 class="text-base font-bold text-gray-900">Chart Builder</h3>
                        <div class="flex gap-2">
                            <button type="button" onclick="addColumn()" class="px-3 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">+ Add Column</button>
                            <button type="button" onclick="addRow()" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-black transition-colors">+ Add Size</button>
                        </div>
                    </div>

                    <!-- Columns Configuration -->
                    <div class="mb-6 p-4 bg-gray-50/70 rounded-xl border border-gray-100">
                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Measurement Labels</label>
                        <div id="column-list" class="flex flex-wrap gap-2">
                            @foreach($sizeChart->data->table_data['headers'] ?? ['Chest'] as $header)
                                <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-3 py-1.5">
                                    <input type="text" value="{{ $header }}" class="col-input text-xs font-bold border-0 p-0 focus:ring-0 w-24" placeholder="Label" oninput="updateUI()">
                                    <button type="button" onclick="this.parentElement.remove(); updateUI();" class="text-rose-500 hover:text-rose-700 font-bold px-1">&times;</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Values Table -->
                    <div class="overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="w-full text-left border-collapse" id="values-table">
                            <thead>
                                <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                    <th class="py-3.5 px-4">Size Code</th>
                                    <th class="py-3.5 px-4">Display Name</th>
                                    @foreach($sizeChart->data->table_data['headers'] ?? [] as $header)
                                        <th class="dyn-th py-3.5 px-4 text-center">{{ $header }}</th>
                                    @endforeach
                                    <th class="actions-head py-3.5 px-4 text-right">Remove</th>
                                </tr>
                            </thead>
                            <tbody id="rows-list" class="divide-y divide-gray-100">
                                @foreach($sizeChart->data->table_data['rows'] ?? [] as $row)
                                    <tr class="size-row hover:bg-gray-50/70 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <select class="sc-code w-full text-xs font-bold border border-gray-200 rounded-xl px-2.5 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-gray-900" onchange="syncName(this)">
                                                <option value="">Select</option>
                                                @foreach($sizes as $size)
                                                    <option value="{{ $size->code }}" data-name="{{ $size->name }}" {{ ($row['size_code'] ?? '') == $size->code ? 'selected' : '' }}>{{ $size->code }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <input type="text" class="sc-name w-full text-xs border border-gray-200 rounded-xl px-2.5 py-2 bg-gray-50" readonly value="{{ $row['size_name'] ?? '' }}">
                                        </td>
                                        @foreach($sizeChart->data->table_data['headers'] ?? [] as $header)
                                            <td class="dyn-td py-3.5 px-4">
                                                <input type="number" step="0.1" class="sc-val w-full text-xs text-center border border-gray-200 rounded-xl px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-gray-900" value="{{ $row['measurements'][$header] ?? 0 }}">
                                            </td>
                                        @endforeach
                                        <td class="py-3.5 px-4 text-right">
                                            <button type="button" onclick="this.closest('tr').remove()" class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">&times;</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right: Settings -->
            <div class="space-y-6">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-6">
                    <h3 class="font-bold border-b pb-4 uppercase text-[10px] tracking-widest text-gray-400">Settings</h3>
                    
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Chart Name</label>
                        <input type="text" name="name" value="{{ $sizeChart->name }}" required class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Unit</label>
                        <select name="unit" class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-bold">
                            <option value="inches" {{ ($sizeChart->data->unit ?? '') == 'inches' ? 'selected' : '' }}>Inches</option>
                            <option value="cm" {{ ($sizeChart->data->unit ?? '') == 'cm' ? 'selected' : '' }}>CM</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Status</label>
                        <select name="is_active" class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-bold">
                            <option value="1" {{ $sizeChart->is_active ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ !$sizeChart->is_active ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Public Notes</label>
                        <textarea name="description" rows="3" class="w-full border border-gray-300 rounded px-3 py-2 text-sm">{{ $sizeChart->description }}</textarea>
                    </div>
                </div>

                <div class="bg-gray-900 rounded-lg p-6 text-white text-center">
                    <div class="text-2xl font-black">{{ $sizeChart->products->count() }}</div>
                    <div class="text-[10px] font-bold uppercase text-gray-500">Linked Products</div>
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
            const th = document.createElement('th'); th.className = 'dyn-th px-4 py-3 text-center'; th.textContent = c;
            thead.insertBefore(th, actH);
        });

        document.querySelectorAll('.size-row').forEach(row => {
            const currentVals = Array.from(row.querySelectorAll('.sc-val')).map(i => i.value);
            row.querySelectorAll('.dyn-td').forEach(td => td.remove());
            const lastTd = row.lastElementChild;
            cols.forEach((c, idx) => {
                const td = document.createElement('td'); td.className = 'dyn-td px-4 py-3';
                const v = currentVals[idx] !== undefined ? currentVals[idx] : '';
                td.innerHTML = `<input type="number" step="0.1" class="sc-val w-full text-xs text-center border-gray-300 rounded p-1.5" value="${v}" placeholder="0">`;
                row.insertBefore(td, lastTd);
            });
        });
    }

    function addColumn() {
        const wrap = document.getElementById('column-list');
        const div = document.createElement('div');
        div.className = 'flex items-center gap-1 bg-white border border-gray-300 rounded px-2 py-1';
        div.innerHTML = `<input type="text" class="col-input text-xs font-bold border-0 p-0 focus:ring-0 w-20" oninput="updateUI()"><button type="button" onclick="this.parentElement.remove(); updateUI();" class="text-red-500 font-bold px-1">&times;</button>`;
        wrap.appendChild(div);
    }

    function addRow() {
        const list = document.getElementById('rows-list');
        const tr = document.createElement('tr'); tr.className = 'size-row';
        tr.innerHTML = `
            <td class="px-4 py-3"><select class="sc-code w-full text-xs font-bold border-gray-300 rounded p-1.5" onchange="syncName(this)"><option value="">Select</option>${sizes.map(s => `<option value="${s.code}" data-name="${s.name}">${s.code}</option>`).join('')}</select></td>
            <td class="px-4 py-3"><input type="text" class="sc-name w-full text-xs border-gray-300 rounded p-1.5 bg-gray-50" readonly></td>
            <td class="px-4 py-3 text-right"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 font-bold">&times;</button></td>
        `;
        list.appendChild(tr);
        updateUI();
    }

    function syncName(s) {
        const row = s.closest('tr');
        row.querySelector('.sc-name').value = s.options[s.selectedIndex].dataset.name || '';
    }

    document.getElementById('size-chart-form').onsubmit = (e) => {
        const headers = Array.from(document.querySelectorAll('.col-input')).map(i => i.value.trim()).filter(v => v);
        const rows = [];
        document.querySelectorAll('.size-row').forEach(tr => {
            const code = tr.querySelector('.sc-code').value;
            if(!code) return;
            const vals = Array.from(tr.querySelectorAll('.sc-val')).map(i => parseFloat(i.value) || 0);
            const m = {}; headers.forEach((h, i) => m[h] = vals[i]);
            rows.push({size_code: code, size_name: tr.querySelector('.sc-name').value, measurements: m});
        });
        document.getElementById('final-json').value = JSON.stringify({headers, rows});
    };
</script>
@endsection