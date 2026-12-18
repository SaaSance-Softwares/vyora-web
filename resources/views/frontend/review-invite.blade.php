<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Your Order - {{ $storeName }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen text-gray-900 antialiased">
    <div class="max-w-lg mx-auto px-4 py-8">
        <div class="text-center mb-6">
            <h1 class="text-xl font-bold tracking-tight text-gray-900">{{ $storeName }}</h1>
            <p class="text-xs text-gray-500 mt-1">Verified Purchase Review</p>
        </div>

        @if(session('success'))
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if(!$usable)
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8 text-center">
                <div class="w-12 h-12 rounded-full bg-gray-100 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h2 class="text-base font-bold text-gray-900">{{ $statusReason }}</h2>
                <p class="text-xs text-gray-500 mt-2">We appreciate your feedback and support.</p>
                <a href="{{ url('/') }}" class="inline-block mt-6 px-5 py-2.5 bg-black text-white text-xs font-bold rounded-xl">
                    Visit Store
                </a>
            </div>
        @else
            <div class="space-y-5">
                @foreach($items as $item)
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                            @if($item['image_url'])
                                <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-14 h-16 object-cover rounded-lg bg-gray-100 shrink-0">
                            @else
                                <div class="w-14 h-16 rounded-lg bg-gray-100 shrink-0"></div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <h2 class="text-sm font-bold text-gray-900 truncate">{{ $item['name'] }}</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Order #{{ $invite->order->order_number }}</p>
                            </div>
                        </div>

                        @if($item['already_reviewed'])
                            <div class="pt-4 text-xs font-semibold text-emerald-700">
                                Reviewed ✓ Thank you for rating this product.
                            </div>
                        @else
                            <form method="POST" action="{{ route('frontend.review-invite.submit', $invite->token) }}" enctype="multipart/form-data" class="pt-4 space-y-4">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Your Rating</label>
                                    <select name="rating" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white">
                                        <option value="5">★★★★★ (5/5 - Excellent)</option>
                                        <option value="4">★★★★☆ (4/5 - Good)</option>
                                        <option value="3">★★★☆☆ (3/5 - Average)</option>
                                        <option value="2">★★☆☆☆ (2/5 - Fair)</option>
                                        <option value="1">★☆☆☆☆ (1/5 - Poor)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Share Your Experience (Optional)</label>
                                    <textarea name="comment" rows="3" maxlength="1000" placeholder="How was the fit, fabric, and quality?" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm"></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Add Photos (Optional)</label>
                                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-500">
                                </div>

                                <button type="submit" class="w-full py-2.5 bg-black hover:bg-gray-800 text-white text-sm font-bold rounded-xl transition-colors">
                                    Submit Review
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>
