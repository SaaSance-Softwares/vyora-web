@extends('layouts.admin')
@section('header', 'Campaign Report — ' . $campaign->name)

@section('content')
@php
    $processed = $campaign->sent_count + $campaign->failed_count;
    $pending = max(0, $campaign->total_recipients - $processed);
    $pct = $campaign->total_recipients > 0 ? min(100, round(($processed / $campaign->total_recipients) * 100)) : 0;
@endphp

<div class="w-full space-y-6" x-data="{ openRow: null }">

    {{-- Top Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.online-store.marketing.whatsapp.index') }}" class="text-sm font-bold text-gray-400 hover:text-gray-900">&larr; Campaigns</a>
                <span class="text-gray-300">/</span>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $campaign->name }}</h1>
                @if($campaign->status === 'completed')
                    <span class="px-2.5 py-1 bg-[#25D366]/10 text-[#1DA851] text-[10px] font-black uppercase tracking-wider rounded-md border border-[#25D366]/20">Completed</span>
                @elseif($campaign->status === 'processing')
                    <span class="px-2.5 py-1 bg-blue-50 text-blue-700 text-[10px] font-black uppercase tracking-wider rounded-md border border-blue-200 animate-pulse">Sending...</span>
                @elseif($campaign->status === 'scheduled')
                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 text-[10px] font-black uppercase tracking-wider rounded-md border border-amber-200">Scheduled</span>
                @elseif($campaign->status === 'paused')
                    <span class="px-2.5 py-1 bg-gray-100 text-gray-700 text-[10px] font-black uppercase tracking-wider rounded-md">Paused</span>
                @elseif($campaign->status === 'failed')
                    <span class="px-2.5 py-1 bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-wider rounded-md border border-red-200">Failed</span>
                @else
                    <span class="px-2.5 py-1 bg-gray-100 text-gray-600 text-[10px] font-black uppercase tracking-wider rounded-md">Draft</span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Template: <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono text-gray-800">{{ $campaign->template_name }}</code> ({{ $campaign->template_language }})
                @if($campaign->scheduled_at)
                    · Scheduled: <strong>{{ $campaign->scheduled_at->format('M d, Y h:i A') }}</strong>
                @endif
                @if($campaign->completed_at)
                    · Completed: <strong>{{ $campaign->completed_at->format('M d, Y h:i A') }}</strong>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.online-store.marketing.whatsapp.show', $campaign) }}"
               class="px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Refresh Report
            </a>
            @if($pending > 0)
                <form action="{{ route('admin.online-store.marketing.whatsapp.dispatch', $campaign) }}" method="POST"
                      x-data="{ dispatching: false }"
                      @submit="if (dispatching) { $event.preventDefault(); return; } dispatching = true;">
                    @csrf
                    <button type="submit" :disabled="dispatching"
                            class="px-4 py-2.5 bg-[#25D366] hover:bg-[#1DA851] text-white text-xs font-bold rounded-xl transition-all shadow-sm flex items-center gap-2 disabled:opacity-70 disabled:cursor-not-allowed">
                        <svg x-show="!dispatching" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <svg x-show="dispatching" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span x-show="!dispatching">Dispatch Next Batch Now ({{ $pending }} Pending)</span>
                        <span x-show="dispatching" x-cloak>Dispatching Batch...</span>
                    </button>
                </form>

                @if(in_array($campaign->status, ['scheduled', 'processing', 'paused']))
                <form action="{{ route('admin.online-store.marketing.whatsapp.toggle-pause', $campaign) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-bold rounded-xl transition-colors">
                        {{ $campaign->status === 'paused' ? 'Resume Campaign' : 'Pause Campaign' }}
                    </button>
                </form>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="px-5 py-4 bg-green-50 border border-green-200 text-green-800 text-sm font-bold rounded-2xl">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="px-5 py-4 bg-red-50 border border-red-200 text-red-700 text-sm font-bold rounded-2xl">
        {{ session('error') }}
    </div>
    @endif

    {{-- Progress Bar & Funnel Metrics --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-gray-900">Delivery Progress</h2>
                <p class="text-xs text-gray-500">Processed {{ number_format($processed) }} of {{ number_format($campaign->total_recipients) }} recipients ({{ $pct }}%)</p>
            </div>
            <span class="text-lg font-black text-[#1DA851]">{{ $pct }}%</span>
        </div>

        <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-[#25D366] rounded-full transition-all" style="width: {{ $pct }}%"></div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 pt-2">
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Targeted (DPDP)</div>
                <div class="text-xl font-black text-gray-900 mt-1">{{ number_format($campaign->total_recipients) }}</div>
            </div>
            <div class="p-4 bg-blue-50/50 rounded-xl border border-blue-100">
                <div class="text-[10px] font-black uppercase tracking-widest text-blue-600">Sent</div>
                <div class="text-xl font-black text-blue-900 mt-1">{{ number_format($campaign->sent_count) }}</div>
            </div>
            <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-100">
                <div class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Delivered</div>
                <div class="text-xl font-black text-emerald-900 mt-1">{{ number_format($campaign->delivered_count) }}</div>
            </div>
            <div class="p-4 bg-[#25D366]/10 rounded-xl border border-[#25D366]/20">
                <div class="text-[10px] font-black uppercase tracking-widest text-[#1DA851]">Read (Blue Tick)</div>
                <div class="text-xl font-black text-gray-900 mt-1">{{ number_format($campaign->read_count) }}</div>
            </div>
            <div class="p-4 bg-red-50/50 rounded-xl border border-red-100">
                <div class="text-[10px] font-black uppercase tracking-widest text-red-600">Failed / Skipped</div>
                <div class="text-xl font-black text-red-700 mt-1">{{ number_format($campaign->failed_count) }}</div>
            </div>
        </div>
    </div>

    {{-- Recipient Delivery Log --}}
    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h2 class="text-sm font-bold text-gray-900">Recipient Delivery Log</h2>
            <span class="text-xs text-gray-400">Live status updated via Meta Webhook</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-white text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-3.5">Customer Name</th>
                        <th class="px-6 py-3.5">Phone Number</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Sent At</th>
                        <th class="px-6 py-3.5">Delivered / Read</th>
                        <th class="px-6 py-3.5">Summary</th>
                        <th class="px-6 py-3.5 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recipients as $r)
                        @php
                            $errorCode = null;
                            $errorReason = $r->error_message;
                            if ($r->error_message && preg_match('/^\(#(\d+)\)\s*(.*)$/s', $r->error_message, $m)) {
                                $errorCode = $m[1];
                                $errorReason = $m[2];
                            }
                        @endphp
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-6 py-3.5 font-bold text-gray-900">{{ $r->customer_name ?: 'Customer' }}</td>
                            <td class="px-6 py-3.5 font-mono text-gray-700">+{{ $r->phone_number }}</td>
                            <td class="px-6 py-3.5">
                                @if($r->status === 'read')
                                    <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-[10px] font-black uppercase rounded border border-blue-200">Read ✓✓</span>
                                @elseif($r->status === 'delivered')
                                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase rounded border border-emerald-200">Delivered ✓✓</span>
                                @elseif($r->status === 'sent')
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] font-black uppercase rounded">Sent ✓</span>
                                @elseif($r->status === 'sending')
                                    <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-[10px] font-black uppercase rounded">Sending...</span>
                                @elseif($r->status === 'failed')
                                    <span class="px-2 py-0.5 bg-red-50 text-red-600 text-[10px] font-black uppercase rounded border border-red-200">Failed</span>
                                @else
                                    <span class="px-2 py-0.5 bg-amber-50 text-amber-700 text-[10px] font-black uppercase rounded">Pending</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-gray-500">
                                {{ $r->sent_at ? $r->sent_at->format('M d, H:i:s') : '—' }}
                            </td>
                            <td class="px-6 py-3.5 text-gray-500">
                                @if($r->read_at)
                                    <span class="text-blue-600 font-semibold">Read {{ $r->read_at->format('H:i:s') }}</span>
                                @elseif($r->delivered_at)
                                    <span>Deliv {{ $r->delivered_at->format('H:i:s') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-3.5">
                                @if($r->error_message)
                                    <span class="text-red-600 font-medium">{{ Str::limit($r->error_message, 60) }}</span>
                                @elseif($r->meta_message_id)
                                    <span class="font-mono text-[10px] text-gray-400">{{ Str::limit($r->meta_message_id, 28) }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <button type="button"
                                        @click="openRow = (openRow === {{ $r->id }} ? null : {{ $r->id }})"
                                        class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">
                                    <span x-text="openRow === {{ $r->id }} ? 'Hide Details' : 'View Details'">View Details</span>
                                </button>
                            </td>
                        </tr>
                        <tr x-show="openRow === {{ $r->id }}" x-cloak class="bg-gray-50/90 border-b border-gray-200">
                            <td colspan="7" class="px-6 py-4">
                                <div class="bg-white border border-gray-200 rounded-xl p-4 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Delivery Timestamps</p>
                                        <div class="space-y-1 text-gray-600">
                                            <div>Sent: <span class="font-semibold text-gray-900">{{ $r->sent_at ? $r->sent_at->format('d M Y, h:i:s A') : '—' }}</span></div>
                                            <div>Delivered: <span class="font-semibold text-gray-900">{{ $r->delivered_at ? $r->delivered_at->format('d M Y, h:i:s A') : '—' }}</span></div>
                                            <div>Read: <span class="font-semibold text-gray-900">{{ $r->read_at ? $r->read_at->format('d M Y, h:i:s A') : '—' }}</span></div>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Meta Message ID</p>
                                        <div class="font-mono text-[11px] text-gray-800 break-all bg-gray-50 px-2.5 py-1.5 rounded-lg border border-gray-100">
                                            {{ $r->meta_message_id ?: 'Not assigned' }}
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Error Code &amp; Reason</p>
                                        @if($r->error_message)
                                            <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                                                @if($errorCode)
                                                    <div class="font-mono font-bold text-[11px]">Error #{{ $errorCode }}</div>
                                                @endif
                                                <div class="font-medium leading-relaxed">{{ $errorReason }}</div>
                                            </div>
                                        @else
                                            <div class="text-gray-400 italic py-1">No errors reported.</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-400">No recipients found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recipients->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $recipients->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
