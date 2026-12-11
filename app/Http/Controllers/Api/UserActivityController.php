<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductListResource;
use App\Models\Cart;
use App\Models\Product;
use App\Models\UserProductActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class UserActivityController extends Controller
{
    /**
     * Track a user product interaction (view, add_to_cart, remove_from_cart, purchase).
     */
    public function track(Request $request)
    {
        if (! Schema::hasTable('user_product_activities')) {
            return response()->json(['success' => false]);
        }

        $productId = (int) $request->input('product_id');
        if ($productId <= 0) {
            return response()->json(['success' => false], 422);
        }

        $userId = auth('sanctum')->id() ?? auth()->id();
        $visitorToken = substr((string) $request->input('visitor_token', ''), 0, 100);
        $action = (string) $request->input('action', 'view');
        $skuId = $request->filled('sku_id') ? (int) $request->input('sku_id') : null;
        $metadata = is_array($request->input('metadata')) ? $request->input('metadata') : null;

        if (! $userId && ! $visitorToken) {
            return response()->json(['success' => false]);
        }

        $query = UserProductActivity::where('product_id', $productId);
        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            $query->whereNull('user_id')->where('visitor_token', $visitorToken);
        }

        $activity = $query->first();

        if (! $activity) {
            $activity = new UserProductActivity([
                'user_id' => $userId,
                'visitor_token' => $visitorToken ?: null,
                'product_id' => $productId,
                'sku_id' => $skuId,
                'view_count' => 0,
                'added_to_cart' => false,
                'purchased' => false,
            ]);
        }

        if ($userId && ! $activity->user_id) {
            $activity->user_id = $userId;
        }
        if ($visitorToken && ! $activity->visitor_token) {
            $activity->visitor_token = $visitorToken;
        }
        if ($skuId) {
            $activity->sku_id = $skuId;
        }
        if ($metadata) {
            $activity->metadata = array_merge($activity->metadata ?? [], $metadata);
        }

        if ($action === 'view') {
            $activity->view_count = ((int) $activity->view_count) + 1;
            $activity->last_viewed_at = now();
        } elseif ($action === 'add_to_cart') {
            $activity->added_to_cart = true;
            $activity->purchased = false;
            $activity->cart_added_at = now();
            $activity->last_viewed_at = $activity->last_viewed_at ?? now();
        } elseif ($action === 'remove_from_cart') {
            $activity->added_to_cart = false;
        } elseif ($action === 'purchase') {
            $activity->purchased = true;
            $activity->added_to_cart = false;
            $activity->purchased_at = now();
        }

        $activity->save();

        return response()->json(['success' => true]);
    }

    /**
     * Sync browser cookie/localStorage activity with the authenticated user's profile
     * so their viewed and cart products appear across all devices.
     */
    public function sync(Request $request)
    {
        if (! Schema::hasTable('user_product_activities')) {
            return response()->json(['success' => false]);
        }

        $userId = auth('sanctum')->id() ?? auth()->id();
        $visitorToken = substr((string) $request->input('visitor_token', ''), 0, 100);
        $viewedIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('viewed_ids', [])))));
        $cartIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('cart_ids', [])))));

        if (! $userId && ! $visitorToken) {
            return response()->json(['success' => false]);
        }

        // 1. If logged in and visitorToken exists, claim guest rows into user's account
        if ($userId && $visitorToken) {
            $guestRows = UserProductActivity::whereNull('user_id')
                ->where('visitor_token', $visitorToken)
                ->get();

            foreach ($guestRows as $guestRow) {
                $existing = UserProductActivity::where('user_id', $userId)
                    ->where('product_id', $guestRow->product_id)
                    ->first();

                if ($existing) {
                    $existing->view_count = max($existing->view_count, $guestRow->view_count);
                    $existing->added_to_cart = $existing->added_to_cart || $guestRow->added_to_cart;
                    if ($guestRow->last_viewed_at && (! $existing->last_viewed_at || $guestRow->last_viewed_at->gt($existing->last_viewed_at))) {
                        $existing->last_viewed_at = $guestRow->last_viewed_at;
                    }
                    if ($guestRow->cart_added_at && (! $existing->cart_added_at || $guestRow->cart_added_at->gt($existing->cart_added_at))) {
                        $existing->cart_added_at = $guestRow->cart_added_at;
                    }
                    $existing->visitor_token = $visitorToken;
                    $existing->save();
                    $guestRow->delete();
                } else {
                    $guestRow->user_id = $userId;
                    $guestRow->save();
                }
            }
        }

        // 2. Upsert local viewed product IDs (in order)
        $now = now();
        foreach (array_slice($viewedIds, 0, 30) as $idx => $pid) {
            $record = UserProductActivity::firstOrNew(
                $userId
                    ? ['user_id' => $userId, 'product_id' => $pid]
                    : ['user_id' => null, 'visitor_token' => $visitorToken, 'product_id' => $pid]
            );
            if ($visitorToken) {
                $record->visitor_token = $visitorToken;
            }
            if (! $record->exists) {
                $record->view_count = 1;
                $record->last_viewed_at = $now->copy()->subSeconds($idx);
            } elseif (! $record->last_viewed_at) {
                $record->last_viewed_at = $now->copy()->subSeconds($idx);
            }
            $record->save();
        }

        // 3. Upsert local cart product IDs
        foreach (array_slice($cartIds, 0, 30) as $idx => $pid) {
            $record = UserProductActivity::firstOrNew(
                $userId
                    ? ['user_id' => $userId, 'product_id' => $pid]
                    : ['user_id' => null, 'visitor_token' => $visitorToken, 'product_id' => $pid]
            );
            if ($visitorToken) {
                $record->visitor_token = $visitorToken;
            }
            $record->added_to_cart = true;
            $record->purchased = false;
            if (! $record->cart_added_at) {
                $record->cart_added_at = $now->copy()->subSeconds($idx);
            }
            if (! $record->last_viewed_at) {
                $record->last_viewed_at = $now->copy()->subSeconds($idx);
            }
            $record->save();
        }

        // 4. Return merged lists so the client stays in sync across devices
        if ($userId) {
            $userActivities = UserProductActivity::where('user_id', $userId)
                ->where('purchased', false)
                ->orderByDesc('added_to_cart')
                ->orderByRaw('COALESCE(cart_added_at, last_viewed_at, updated_at) DESC')
                ->limit(30)
                ->get();

            return response()->json([
                'success' => true,
                'viewed_ids' => $userActivities->pluck('product_id')->values()->all(),
                'cart_ids' => $userActivities->where('added_to_cart', true)->pluck('product_id')->values()->all(),
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Fetch personalized products (added to cart & recently viewed) or fallback for new visitors.
     */
    public function recommendations(Request $request)
    {
        $userId = auth('sanctum')->id() ?? auth()->id();
        $visitorToken = substr((string) ($request->input('visitor_token') ?: $request->cookie('vyora_visitor_token', '')), 0, 100);
        $sourceMode = $request->input('source_mode', 'both'); // 'both' | 'cart_only' | 'viewed_only'
        $fallbackMode = $request->input('fallback_mode', 'top_viewed'); // 'top_viewed' | 'hide'
        $limit = max(1, min(24, (int) $request->input('limit', 8)));

        $localCartIds = array_filter(array_map('intval', explode(',', (string) $request->input('cart_ids', ''))));
        $localViewedIds = array_filter(array_map('intval', explode(',', (string) $request->input('viewed_ids', ''))));

        // Also check cookie if query params are empty
        if (empty($localViewedIds) && $request->hasCookie('vyora_recent_views')) {
            $cookieViews = json_decode((string) $request->cookie('vyora_recent_views'), true);
            if (is_array($cookieViews)) {
                $localViewedIds = array_filter(array_map('intval', $cookieViews));
            }
        }

        $dbCartProductIds = [];
        $dbViewedProductIds = [];

        if (Schema::hasTable('user_product_activities')) {
            if ($userId) {
                $activities = UserProductActivity::where('user_id', $userId)
                    ->where('purchased', false)
                    ->orderByDesc('added_to_cart')
                    ->orderByRaw('COALESCE(cart_added_at, last_viewed_at, updated_at) DESC')
                    ->limit(40)
                    ->get();

                $dbCartProductIds = $activities->where('added_to_cart', true)->pluck('product_id')->toArray();
                $dbViewedProductIds = $activities->pluck('product_id')->toArray();
            } elseif ($visitorToken) {
                $activities = UserProductActivity::where('visitor_token', $visitorToken)
                    ->where('purchased', false)
                    ->orderByDesc('added_to_cart')
                    ->orderByRaw('COALESCE(cart_added_at, last_viewed_at, updated_at) DESC')
                    ->limit(40)
                    ->get();

                $dbCartProductIds = $activities->where('added_to_cart', true)->pluck('product_id')->toArray();
                $dbViewedProductIds = $activities->pluck('product_id')->toArray();
            }
        }

        // Also check active server-side Cart for logged-in user
        if ($userId && Schema::hasTable('carts')) {
            $activeCart = Cart::with('items.sku')
                ->where('user_id', $userId)
                ->whereIn('status', ['active', 'abandoned'])
                ->latest()
                ->first();

            if ($activeCart && $activeCart->items) {
                foreach ($activeCart->items as $cItem) {
                    if ($cItem->sku && $cItem->sku->product_id) {
                        $dbCartProductIds[] = (int) $cItem->sku->product_id;
                    }
                }
            }
        }

        $allCartProductIds = array_values(array_unique(array_merge($localCartIds, $dbCartProductIds)));
        $allViewedProductIds = array_values(array_unique(array_merge($localViewedIds, $dbViewedProductIds)));

        if ($sourceMode === 'cart_only') {
            $orderedProductIds = $allCartProductIds;
        } elseif ($sourceMode === 'viewed_only') {
            $orderedProductIds = $allViewedProductIds;
        } else {
            // 'both': Cart items (not checked out) first, then Viewed items
            $orderedProductIds = array_values(array_unique(array_merge($allCartProductIds, $allViewedProductIds)));
        }

        if (! empty($orderedProductIds)) {
            $orderedProductIds = array_slice($orderedProductIds, 0, $limit);

            $orderByRaw = 'CASE products.id ';
            foreach ($orderedProductIds as $index => $pid) {
                $orderByRaw .= 'WHEN '.((int) $pid).' THEN '.((int) $index).' ';
            }
            $orderByRaw .= 'ELSE '.count($orderedProductIds).' END';

            $products = Product::where('is_active', true)
                ->whereIn('id', $orderedProductIds)
                ->with(['skus.color', 'images', 'categories.parent.parent', 'categoryMasterImages'])
                ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
                ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)])
                ->orderByRaw($orderByRaw)
                ->take($limit)
                ->get();

            if ($products->count() > 0) {
                return ProductListResource::collection($products)->additional([
                    'meta' => [
                        'is_fallback' => false,
                        'hidden' => false,
                        'source' => 'personalized',
                        'cart_product_ids' => $allCartProductIds,
                    ],
                ]);
            }
        }

        // User is totally new (no cart or viewed products found)
        if ($fallbackMode === 'hide') {
            return response()->json([
                'data' => [],
                'meta' => [
                    'is_fallback' => true,
                    'hidden' => true,
                    'source' => 'none',
                    'cart_product_ids' => [],
                ],
            ]);
        }

        // Option 2: Show section with Top Viewed Products
        $fallbackQuery = Product::where('is_active', true)
            ->with(['skus.color', 'images', 'categories.parent.parent', 'categoryMasterImages'])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)]);

        if (Schema::hasColumn('products', 'view_count')) {
            $fallbackQuery->orderByDesc('view_count');
        }
        $fallbackProducts = $fallbackQuery->latest()->take($limit)->get();

        return ProductListResource::collection($fallbackProducts)->additional([
            'meta' => [
                'is_fallback' => true,
                'hidden' => false,
                'source' => 'top_viewed',
                'cart_product_ids' => [],
            ],
        ]);
    }
}
