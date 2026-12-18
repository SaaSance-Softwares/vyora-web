@extends('layouts.admin')
@section('header', 'Email Subscribers')
@section('content')
<div class="w-full space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Newsletter Subscribers</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage users who opted in to your marketing newsletter.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.newsletter-subscribers.export') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path></svg>
                Export CSV
            </a>
        </div>
    </div>

    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        @if($subscribers->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70">
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">IP Address</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Subscribed At</th>
                            <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($subscribers as $sub)
                            <tr class="hover:bg-gray-50/70 transition-colors align-top">
                                <td class="py-4 px-4">
                                    <div class="text-sm font-bold text-gray-900">{{ $sub->email }}</div>
                                </td>
                                <td class="py-4 px-4 text-xs font-mono text-gray-500">
                                    {{ $sub->ip_address ?? '—' }}
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $sub->status === 'subscribed' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $sub->status }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-xs text-gray-500">
                                    {{ $sub->created_at->format('d M Y, h:i A') }}
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <form action="{{ route('admin.newsletter-subscribers.destroy', $sub->id) }}" method="POST" onsubmit="return confirm('Delete this subscriber?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($subscribers->hasPages())
                <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                    {{ $subscribers->links() }}
                </div>
            @endif
        @else
            <div class="py-20 text-center text-sm font-semibold text-gray-500">
                No subscribers found.
            </div>
        @endif
    </div>
</div>
@endsection
