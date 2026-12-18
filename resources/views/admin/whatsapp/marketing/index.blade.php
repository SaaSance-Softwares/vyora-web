@extends('layouts.admin')
@section('header', 'WhatsApp Marketing')

@section('content')
<div class="w-full space-y-6">

    {{-- Top Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-[#25D366]/10 border border-[#25D366]/20 rounded-2xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-[#1DA851]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">WhatsApp Marketing</h1>
                    <span class="px-2.5 py-0.5 bg-purple-100 text-purple-700 text-[10px] font-black uppercase tracking-widest rounded-full border border-purple-200">
                        DPDP Compliant
                    </span>
                </div>
                <p class="text-sm text-gray-500 font-medium">Schedule promotional broadcasts (Image, Text, Action Buttons) exclusively to DPDP opted-in customers.</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.whatsapp.templates.index') }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition-colors shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                Templates ({{ $approvedMarketingTemplatesCount }})
            </a>
            <a href="{{ route('admin.whatsapp.templates.create') }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-800 text-sm font-bold rounded-xl hover:bg-gray-50 transition-colors shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4 text-[#1DA851]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Create Template
            </a>
            <a href="{{ route('admin.online-store.marketing.whatsapp.create') }}" class="px-5 py-2.5 bg-[#25D366] hover:bg-[#1DA851] text-white text-sm font-bold rounded-xl transition-all shadow-sm shadow-[#25D366]/20 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                Create Campaign
            </a>
        </div>
    </div>

    @if(!$isWhatsappEnabled)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <p class="text-sm text-amber-800 font-medium">
                <strong>WhatsApp Cloud API is currently disabled or missing credentials.</strong> Enable it in Integrations before dispatching live campaigns.
            </p>
        </div>
        <a href="{{ route('admin.online-store.integrations.show', 'whatsapp') }}" class="px-3.5 py-1.5 bg-amber-600 text-white text-xs font-bold rounded-lg hover:bg-amber-700 shrink-0">
            Configure API
        </a>
    </div>
    @endif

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

    {{-- Stats Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">DPDP Opted-In Audience</span>
                <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-gray-900">{{ number_format($dpdpOptedInCount) }}</div>
            <p class="text-xs text-gray-500 mt-1">{{ number_format($pastBuyersCount) }} buyers · {{ number_format($abandonedCartCount) }} cart abandoners</p>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Messages Sent</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-gray-900">{{ number_format($totalSent) }}</div>
            <p class="text-xs text-gray-500 mt-1">Across {{ $campaigns->total() }} campaigns</p>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Delivered</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-gray-900">{{ number_format($totalDelivered) }}</div>
            <p class="text-xs text-gray-500 mt-1">
                {{ $totalSent > 0 ? round(($totalDelivered / $totalSent) * 100, 1) : 0 }}% delivery rate
            </p>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Read (Opened)</span>
                <span class="w-8 h-8 rounded-lg bg-[#25D366]/10 text-[#1DA851] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-gray-900">{{ number_format($totalRead) }}</div>
            <p class="text-xs text-gray-500 mt-1">
                {{ $totalDelivered > 0 ? round(($totalRead / $totalDelivered) * 100, 1) : 0 }}% read rate (via webhook)
            </p>
        </div>
    </div>

    {{-- Campaigns List --}}
    <div class="bg-white rounded-3xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h2 class="text-base font-bold text-gray-900">Promotional Campaigns</h2>
                <p class="text-xs text-gray-500">Scheduled campaigns are dispatched automatically every minute via the server cron job.</p>
            </div>
            <a href="{{ route('admin.settings.cron') }}" class="text-xs font-bold text-gray-500 hover:text-gray-900 flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Cron Job Setup
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-white text-[11px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4">Campaign</th>
                        <th class="px-6 py-4">Template</th>
                        <th class="px-6 py-4">Audience (DPDP)</th>
                        <th class="px-6 py-4">Schedule</th>
                        <th class="px-6 py-4">Progress / Funnel</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($campaigns as $campaign)
                        @php
                            $processed = $campaign->sent_count + $campaign->failed_count;
                            $pct = $campaign->total_recipients > 0 ? min(100, round(($processed / $campaign->total_recipients) * 100)) : 0;
                            $audienceLabels = [
                                'dpdp_opted_in' => 'All DPDP Opted-In',
                                'past_buyers' => 'Past Buyers (Opted-In)',
                                'repeat_buyers' => 'Repeat Buyers (2+ Orders)',
                                'no_orders_yet' => 'Registered (No Orders Yet)',
                                'abandoned_carts' => 'Abandoned Carts (Opted-In)',
                                'custom_numbers' => 'Custom Phone List',
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.online-store.marketing.whatsapp.show', $campaign) }}" class="font-bold text-gray-900 hover:text-[#1DA851] transition-colors block">
                                    {{ $campaign->name }}
                                </a>
                                <span class="text-xs text-gray-400">Created {{ $campaign->created_at->format('M d, Y H:i') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-mono text-xs font-semibold text-gray-800 bg-gray-100 px-2 py-1 rounded">
                                    {{ $campaign->template_name }}
                                </span>
                                <span class="text-[10px] text-gray-400 ml-1">({{ $campaign->template_language }})</span>
                                @if($campaign->header_image_path)
                                    <div class="text-[10px] text-emerald-600 font-semibold mt-1 flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        Image Banner Attached
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800 text-xs">{{ $audienceLabels[$campaign->audience_type] ?? $campaign->audience_type }}</div>
                                <div class="text-xs text-gray-400">{{ number_format($campaign->total_recipients) }} recipients</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs">
                                @if($campaign->scheduled_at)
                                    <div class="font-semibold text-gray-800">{{ $campaign->scheduled_at->format('M d, Y') }}</div>
                                    <div class="text-gray-400">{{ $campaign->scheduled_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">Not scheduled</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 min-w-[200px]">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-bold text-gray-700">{{ $processed }} / {{ $campaign->total_recipients }}</span>
                                    <span class="text-gray-400">{{ $pct }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden mb-1.5">
                                    <div class="h-full bg-[#25D366] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="flex items-center gap-3 text-[11px] text-gray-500">
                                    <span>Sent: <strong class="text-gray-800">{{ $campaign->sent_count }}</strong></span>
                                    <span>Deliv: <strong class="text-emerald-600">{{ $campaign->delivered_count }}</strong></span>
                                    <span>Read: <strong class="text-blue-600">{{ $campaign->read_count }}</strong></span>
                                    @if($campaign->failed_count > 0)
                                        <span>Failed: <strong class="text-red-600">{{ $campaign->failed_count }}</strong></span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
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
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.online-store.marketing.whatsapp.show', $campaign) }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-lg transition-colors">
                                        View Report
                                    </a>
                                    <form action="{{ route('admin.online-store.marketing.whatsapp.destroy', $campaign) }}" method="POST" onsubmit="return confirm('Delete this campaign and its recipient logs?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete Campaign">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <div class="w-12 h-12 bg-[#25D366]/10 rounded-2xl flex items-center justify-center mx-auto mb-3 text-[#1DA851]">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                                </div>
                                <h3 class="text-sm font-bold text-gray-900 mb-1">No WhatsApp Campaigns Yet</h3>
                                <p class="text-xs text-gray-500 max-w-md mx-auto mb-4">
                                    Create your first promotional campaign with an image banner, dynamic customer variables, and action buttons (Shop Now, Visit Website, Call).
                                </p>
                                <a href="{{ route('admin.online-store.marketing.whatsapp.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-[#25D366] text-white text-xs font-bold rounded-xl hover:bg-[#1DA851] transition-colors">
                                    + Create First Campaign
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($campaigns->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
