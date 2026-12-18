@extends('layouts.admin')

@section('title', 'Product Reviews')
@section('header', 'Product Reviews')

@section('content')
<div class="w-full space-y-6">

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Product Reviews</h1>
            <p class="text-sm text-gray-500 mt-0.5">Moderate customer ratings, inspect uploaded photos, and post official store replies.</p>
        </div>
    </div>

    {{-- ===== KPI SUMMARY CARDS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Reviews</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['total_reviews'] ?? 0) }}</p>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $stats['approved'] ?? 0 }} published</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-gray-900 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Average Rating</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['avg_rating'] ?? 0, 1) }} <span class="text-amber-400 text-lg">★</span></p>
                <p class="text-xs text-gray-500 font-medium mt-1">Out of 5.0 stars</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Pending / Hidden</p>
                <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($kpis['pending_approval'] ?? 0) }}</p>
                <p class="text-xs text-gray-500 font-medium mt-1">Awaiting moderation</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            </div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Photo Reviews</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format($kpis['with_photos'] ?? 0) }}</p>
                <p class="text-xs text-indigo-600 font-semibold mt-1">Reviews with customer images</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
        </div>
    </div>

    {{-- ===== STATUS TABS ===== --}}
    @php
        $tabs = [
            'all'      => ['label' => 'All Reviews',      'dot' => 'bg-gray-900'],
            'approved' => ['label' => 'Approved',         'dot' => 'bg-emerald-500'],
            'pending'  => ['label' => 'Pending / Hidden', 'dot' => 'bg-amber-500'],
        ];
        $activeStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($tabs as $key => $cfg)
            @php $isActive = $activeStatus === $key; @endphp
            <a href="{{ route('admin.reviews.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border {{ $isActive ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $cfg['dot'] }}"></span>
                <span>{{ $cfg['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $stats[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ===== SEARCH & FILTER BAR ===== --}}
    <form method="GET" action="{{ route('admin.reviews.index') }}" class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-5 relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search product, customer, or review text..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
            </div>

            <div class="md:col-span-3">
                <select name="rating" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Star Ratings</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" {{ (string) request('rating') === (string) $r ? 'selected' : '' }}>{{ $r }} {{ Str::plural('Star', $r) }}</option>
                    @endfor
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="has_images" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
                    <option value="">All Media</option>
                    <option value="1" {{ request('has_images') === '1' ? 'selected' : '' }}>With Photos Only</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center justify-end gap-2">
                @if(request('search') || request('rating') || request('has_images'))
                    <a href="{{ route('admin.reviews.index', ['status' => $activeStatus]) }}"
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

    {{-- ===== BULK ACTION BAR ===== --}}
    <form action="{{ route('admin.reviews.bulk') }}" method="POST" id="bulk-action-form" style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulk-action-input" value="approve">
        <div id="bulk-action-inputs"></div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs font-bold text-gray-700"><span id="selected-count">0</span> reviews selected</span>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="executeBulkAction('approve')" class="px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-lg hover:bg-emerald-100 transition-colors">Approve Selected</button>
                <button type="button" onclick="executeBulkAction('reject')" class="px-3 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-lg hover:bg-amber-100 transition-colors">Hide Selected</button>
                <button type="button" onclick="executeBulkAction('delete')" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-lg hover:bg-rose-100 transition-colors">Delete Selected</button>
            </div>
        </div>
    </form>

    {{-- ===== REVIEWS TABLE ===== --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70">
                        <th class="py-3.5 px-4 w-10">
                            <input type="checkbox" id="select-all" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        </th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Rating & Status</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Review & Media</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="py-3.5 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reviews as $review)
                        <tr class="hover:bg-gray-50/70 transition-colors align-top">
                            <td class="py-4 px-4">
                                <input type="checkbox" value="{{ $review->id }}" class="review-checkbox rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    @if($review->product?->image_url)
                                        <img src="{{ $review->product->image_url }}" class="w-10 h-12 rounded-lg object-cover border border-gray-100 shrink-0">
                                    @else
                                        <div class="w-10 h-12 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 text-sm truncate max-w-[190px]">{{ $review->product?->name ?? 'Deleted Product' }}</div>
                                        @if($review->product?->slug)
                                            <a href="{{ url('/p/' . $review->product->slug) }}" target="_blank" class="text-[11px] font-semibold text-indigo-600 hover:underline">View Product</a>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="font-bold text-gray-900 text-sm">{{ $review->user?->name ?? $review->reviewer_name ?? 'Verified Buyer' }}</div>
                                @if($review->user?->email)
                                    <div class="text-xs text-gray-400 mt-0.5 truncate max-w-[160px]">{{ $review->user->email }}</div>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex items-center gap-0.5 text-amber-400">
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="w-4 h-4 fill-current {{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-200' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endfor
                                </div>
                                <div class="mt-1.5">
                                    @if($review->is_approved)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                                            Approved
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800">
                                            Pending
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <button type="button" onclick="openReplyModal({{ $review->id }}, `{{ htmlspecialchars($review->admin_reply) }}`, `{{ htmlspecialchars($review->user?->name ?? $review->reviewer_name ?? 'Verified Buyer') }}`, {{ $review->rating }}, `{{ htmlspecialchars($review->comment) }}`)" class="text-left group w-full">
                                    <p class="text-xs text-gray-700 max-w-xs truncate group-hover:text-gray-900 group-hover:underline">
                                        {{ $review->comment ?: 'No written comment' }}
                                    </p>
                                    <span class="text-[10px] text-indigo-600 font-semibold">Read full & reply</span>
                                </button>

                                @if($review->images->count() > 0)
                                    <div class="flex flex-wrap gap-2 mt-2">
                                        @foreach($review->images as $image)
                                            <div class="relative group inline-block">
                                                <a href="{{ asset($image->image_path) }}" target="_blank" class="block">
                                                    @php
                                                        $ext = strtolower(pathinfo($image->image_path, PATHINFO_EXTENSION));
                                                        $isHeic = in_array($ext, ['heic', 'heif']);
                                                    @endphp
                                                    @if($isHeic)
                                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-[9px] font-bold text-gray-500 border border-gray-200">HEIC</div>
                                                    @else
                                                        <img src="{{ asset($image->image_path) }}" class="w-10 h-10 rounded-lg object-cover border border-gray-200" onerror="this.onerror=null; this.outerHTML='<div class=\'w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-[9px] font-bold text-gray-500 border border-gray-200\'>IMG</div>';">
                                                    @endif
                                                </a>
                                                <form action="{{ route('admin.reviews.images.destroy', $image->id) }}" method="POST" class="absolute -top-1.5 -right-1.5 opacity-0 group-hover:opacity-100 transition-opacity z-10" onsubmit="return confirm('Delete this image?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="bg-rose-600 text-white rounded-full p-0.5 shadow hover:bg-rose-700">
                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if($review->admin_reply)
                                    <div class="mt-2 bg-gray-50 border-l-2 border-gray-900 px-2.5 py-1.5 rounded-r-lg text-[11px] text-gray-700 max-w-xs">
                                        <span class="font-bold text-gray-900">Reply:</span> {{ $review->admin_reply }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <div class="text-xs font-semibold text-gray-700">{{ $review->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-gray-400 mt-0.5">{{ $review->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="{{ route('admin.reviews.bulk') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="selected_ids[]" value="{{ $review->id }}">
                                        @if($review->is_approved)
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="px-2.5 py-1.5 border border-gray-200 bg-white text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition-colors">Hide</button>
                                        @else
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="px-2.5 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold hover:bg-emerald-100 transition-colors">Approve</button>
                                        @endif
                                    </form>
                                    <button type="button" onclick="openReplyModal({{ $review->id }}, `{{ htmlspecialchars($review->admin_reply) }}`, `{{ htmlspecialchars($review->user?->name ?? $review->reviewer_name ?? 'Verified Buyer') }}`, {{ $review->rating }}, `{{ htmlspecialchars($review->comment) }}`)" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition-colors">
                                        Reply
                                    </button>
                                    <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" onsubmit="return confirm('Delete this review completely?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold hover:bg-rose-100 transition-colors">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-20 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                    <p class="font-semibold text-gray-500">No reviews found matching your filters</p>
                                    @if(request()->except('page'))
                                        <a href="{{ route('admin.reviews.index') }}" class="text-sm text-indigo-600 font-semibold hover:underline">Clear all filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reviews->hasPages())
            <div class="px-4 py-4 border-t border-gray-100 bg-gray-50/40">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Reply Modal -->
<div id="replyModal" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Review Details & Reply</h3>
                <p class="text-xs text-gray-500 mt-0.5">Your response appears publicly on the product page.</p>
            </div>
            <button type="button" onclick="closeReplyModal()" class="text-gray-400 hover:text-gray-900">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 mb-5">
            <div class="flex justify-between items-center mb-2">
                <span id="modalCustomerName" class="font-bold text-xs text-gray-900">Customer</span>
                <div class="flex text-amber-400" id="modalStars"></div>
            </div>
            <p id="modalComment" class="text-xs text-gray-700 whitespace-pre-wrap">"Comment"</p>
        </div>

        <form id="replyForm" method="POST" action="">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Your Reply</label>
                <textarea name="admin_reply" id="admin_reply_input" rows="4" class="w-full border border-gray-200 rounded-xl py-2.5 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent" placeholder="Type your response here..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeReplyModal()" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition-colors">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors">Save Reply</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openReplyModal(reviewId, currentReply, customerName, rating, comment) {
        document.getElementById('replyModal').classList.remove('hidden');
        document.getElementById('replyForm').action = `{{ route('admin.reviews.reply', '__ID__') }}`.replace('__ID__', reviewId);
        document.getElementById('admin_reply_input').value = currentReply || '';

        document.getElementById('modalCustomerName').textContent = customerName;
        document.getElementById('modalComment').textContent = comment ? '"' + comment + '"' : 'No text provided.';

        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            if (i <= rating) {
                starsHtml += '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>';
            } else {
                starsHtml += '<svg class="w-4 h-4 text-gray-300 fill-current" viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>';
            }
        }
        document.getElementById('modalStars').innerHTML = starsHtml;
    }

    function closeReplyModal() {
        document.getElementById('replyModal').classList.add('hidden');
    }

    function updateBulkActionBar() {
        const checkboxes = document.querySelectorAll('.review-checkbox:checked');
        const bulkActionForm = document.getElementById('bulk-action-form');
        const selectedCount = document.getElementById('selected-count');

        selectedCount.textContent = checkboxes.length;
        bulkActionForm.style.display = checkboxes.length > 0 ? 'block' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('select-all');
        const checkboxes = document.querySelectorAll('.review-checkbox');

        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkActionBar();
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateBulkActionBar();
                if (!this.checked) {
                    selectAll.checked = false;
                } else if (document.querySelectorAll('.review-checkbox:checked').length === checkboxes.length) {
                    selectAll.checked = true;
                }
            });
        });
    });

    function executeBulkAction(action) {
        let msg = '';
        if (action === 'reject') {
            msg = 'Are you sure you want to hide the selected reviews from the storefront?';
        } else if (action === 'delete') {
            msg = 'Are you sure you want to permanently delete the selected reviews? This cannot be undone.';
        }

        if (msg === '' || confirm(msg)) {
            const container = document.getElementById('bulk-action-inputs');
            container.innerHTML = '';

            document.querySelectorAll('.review-checkbox:checked').forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });

            document.getElementById('bulk-action-input').value = action;
            document.getElementById('bulk-action-form').submit();
        }
    }
</script>
@endpush
