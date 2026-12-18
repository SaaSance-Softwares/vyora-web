@extends('layouts.admin')

@section('title', 'System Logs')
@section('header', 'System Logs')

@section('content')
<div class="w-full space-y-6" x-data="{
    expandAll: false,
    copiedIdx: null,
    copyLog(text, idx) {
        navigator.clipboard.writeText(text).then(() => {
            this.copiedIdx = idx;
            setTimeout(() => { if (this.copiedIdx === idx) this.copiedIdx = null; }, 2000);
        });
    }
}">

    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">System Logs</h1>
            @if($selectedMeta)
                <p class="text-xs text-gray-500 mt-0.5">
                    Viewing <span class="font-mono font-semibold text-gray-700">{{ $selectedFile }}</span>
                    · {{ $selectedMeta['size_human'] }}
                    · Last updated {{ $selectedMeta['modified_at']->diffForHumans() }}
                </p>
            @endif
        </div>

        @if($selectedFile)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.settings.logs', request()->query()) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                Refresh
            </a>

            <a href="{{ route('admin.settings.logs.download', ['file' => $selectedFile]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-black hover:bg-gray-800 text-white rounded-xl text-xs font-bold transition-all">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                Download
            </a>

            <form method="POST" action="{{ route('admin.settings.logs.clear') }}" onsubmit="return confirm('Clear all contents of {{ $selectedFile }}?');">
                @csrf
                <input type="hidden" name="file" value="{{ $selectedFile }}">
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-800 rounded-xl text-xs font-bold transition-all">
                    Clear File
                </button>
            </form>

            @if($selectedFile !== 'laravel.log')
            <form method="POST" action="{{ route('admin.settings.logs.delete') }}" onsubmit="return confirm('Permanently delete {{ $selectedFile }}?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="file" value="{{ $selectedFile }}">
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-red-50 border border-red-200 hover:bg-red-100 text-red-700 rounded-xl text-xs font-bold transition-all">
                    Delete
                </button>
            </form>
            @endif
        </div>
        @endif
    </div>

    @if(session('success'))
        <div class="px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="px-4 py-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
            {{ session('error') }}
        </div>
    @endif

    @if($isTruncated)
        <div class="px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium rounded-xl">
            This log file is larger than 10 MB. Showing entries from the most recent 5 MB. Use <strong>Download</strong> to inspect the complete file.
        </div>
    @endif

    {{-- Level Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.settings.logs', ['file' => $selectedFile]) }}"
            class="bg-white border border-gray-100 rounded-2xl shadow-sm p-4 shadow-sm hover:border-gray-300 transition-all">
            <div class="text-[11px] font-black uppercase tracking-widest text-gray-400">Parsed Entries</div>
            <div class="text-2xl font-black text-gray-900 mt-1">{{ number_format($totalParsed) }}</div>
            <div class="text-[11px] text-gray-500 mt-0.5">Matching current filter: {{ number_format($paginatedLogs->total()) }}</div>
        </a>

        <a href="{{ route('admin.settings.logs', ['file' => $selectedFile, 'level' => 'ERROR']) }}"
            class="bg-white border rounded-2xl p-4 shadow-sm transition-all {{ request('level') === 'ERROR' ? 'border-red-500 ring-1 ring-red-500' : 'border-gray-200 hover:border-red-300' }}">
            <div class="text-[11px] font-black uppercase tracking-widest text-red-500">Errors & Critical</div>
            <div class="text-2xl font-black text-red-600 mt-1">{{ number_format($levelCounts['ERROR']) }}</div>
            <div class="text-[11px] text-gray-500 mt-0.5">Click to filter errors</div>
        </a>

        <a href="{{ route('admin.settings.logs', ['file' => $selectedFile, 'level' => 'WARNING']) }}"
            class="bg-white border rounded-2xl p-4 shadow-sm transition-all {{ request('level') === 'WARNING' ? 'border-amber-500 ring-1 ring-amber-500' : 'border-gray-200 hover:border-amber-300' }}">
            <div class="text-[11px] font-black uppercase tracking-widest text-amber-600">Warnings</div>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ number_format($levelCounts['WARNING']) }}</div>
            <div class="text-[11px] text-gray-500 mt-0.5">Click to filter warnings</div>
        </a>

        <a href="{{ route('admin.settings.logs', ['file' => $selectedFile, 'level' => 'INFO']) }}"
            class="bg-white border rounded-2xl p-4 shadow-sm transition-all {{ request('level') === 'INFO' ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-200 hover:border-blue-300' }}">
            <div class="text-[11px] font-black uppercase tracking-widest text-blue-600">Info & Notice</div>
            <div class="text-2xl font-black text-blue-600 mt-1">{{ number_format($levelCounts['INFO']) }}</div>
            <div class="text-[11px] text-gray-500 mt-0.5">Debug entries: {{ number_format($levelCounts['DEBUG']) }}</div>
        </a>
    </div>

    {{-- Filter Toolbar --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.settings.logs') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-3">
                <label for="file" class="block text-[11px] font-black uppercase tracking-widest text-gray-500 mb-1.5">Log File</label>
                <select id="file" name="file" onchange="this.form.submit()"
                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl px-3 py-2.5 text-xs font-medium text-gray-900">
                    @forelse($files as $file)
                        <option value="{{ $file }}" {{ $selectedFile === $file ? 'selected' : '' }}>
                            {{ $file }} ({{ $fileMeta[$file]['size_human'] ?? '' }})
                        </option>
                    @empty
                        <option value="">No log files found</option>
                    @endforelse
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="level" class="block text-[11px] font-black uppercase tracking-widest text-gray-500 mb-1.5">Level</label>
                <select id="level" name="level" onchange="this.form.submit()"
                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl px-3 py-2.5 text-xs font-medium text-gray-900">
                    <option value="ALL">All Levels</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl }}" {{ strtoupper((string) request('level')) === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="date" class="block text-[11px] font-black uppercase tracking-widest text-gray-500 mb-1.5">Date</label>
                <input type="date" id="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()"
                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl px-3 py-2 text-xs font-medium text-gray-900">
            </div>

            <div class="md:col-span-3">
                <label for="q" class="block text-[11px] font-black uppercase tracking-widest text-gray-500 mb-1.5">Search Message / Stack</label>
                <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="e.g. WhatsApp, SQLSTATE, Order..."
                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-black rounded-xl px-3 py-2.5 text-xs text-gray-900">
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition-all">
                    Filter
                </button>
                @if(request()->filled('q') || request()->filled('date') || (request()->filled('level') && request('level') !== 'ALL'))
                    <a href="{{ route('admin.settings.logs', ['file' => $selectedFile]) }}"
                        class="px-3 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-all">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Log Entries Table --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden shadow-sm">
        <div class="px-6 py-3.5 border-b border-gray-100 bg-gray-50/70 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs font-bold text-gray-700">
                Showing {{ $paginatedLogs->firstItem() ?? 0 }}–{{ $paginatedLogs->lastItem() ?? 0 }} of {{ number_format($paginatedLogs->total()) }} entries
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="expandAll = !expandAll"
                    class="text-xs font-bold text-gray-600 hover:text-black transition-colors">
                    <span x-show="!expandAll">Expand All</span>
                    <span x-show="expandAll" x-cloak>Collapse All</span>
                </button>
            </div>
        </div>

        <div class="divide-y divide-gray-100">
            @forelse($paginatedLogs as $idx => $log)
                @php
                    $badgeColor = match($log['level']) {
                        'ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT' => 'bg-red-50 text-red-700 border-red-200',
                        'WARNING' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'INFO', 'NOTICE' => 'bg-blue-50 text-blue-700 border-blue-200',
                        default => 'bg-gray-100 text-gray-700 border-gray-200',
                    };
                    $fullEntry = "[{$log['date']}] {$log['env']}.{$log['level']}: {$log['summary']}" . (!empty($log['stack']) ? "\n" . $log['stack'] : '');
                @endphp
                <div x-data="{ open: false }" x-effect="open = expandAll" class="hover:bg-gray-50/70 transition-colors">
                    <div class="px-6 py-3.5 flex items-start gap-4 cursor-pointer" @click="open = !open">
                        <div class="w-40 shrink-0 text-xs font-mono text-gray-500 pt-0.5">
                            {{ $log['date'] }}
                        </div>

                        <div class="w-24 shrink-0">
                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-full border {{ $badgeColor }}">
                                {{ $log['level'] }}
                            </span>
                        </div>

                        <div class="w-24 shrink-0 text-xs font-mono text-gray-400 pt-0.5 truncate">
                            {{ $log['env'] }}
                        </div>

                        <div class="flex-1 min-w-0 font-mono text-xs text-gray-900 break-words">
                            <div :class="open ? 'font-bold text-gray-900' : 'line-clamp-2'">
                                {{ $log['summary'] }}
                            </div>
                        </div>

                        <div class="shrink-0 text-gray-400 pt-0.5">
                            <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>

                    <div x-show="open" x-cloak class="px-6 pb-4 pt-1 space-y-2.5 bg-gray-50/60 border-t border-gray-100">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Full Entry & Stack Trace</span>
                            <button type="button" @click.stop="copyLog(@js($fullEntry), {{ $idx }})"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-all"
                                :class="copiedIdx === {{ $idx }} ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100'">
                                <span x-show="copiedIdx !== {{ $idx }}">Copy Entry</span>
                                <span x-show="copiedIdx === {{ $idx }}" x-cloak>Copied!</span>
                            </button>
                        </div>
                        <pre class="bg-gray-900 text-gray-100 p-4 rounded-xl text-xs font-mono overflow-x-auto whitespace-pre-wrap leading-relaxed">{{ $fullEntry }}</pre>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center text-xs text-gray-500">
                    No log entries matched your filters.
                </div>
            @endforelse
        </div>

        @if($paginatedLogs->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $paginatedLogs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
