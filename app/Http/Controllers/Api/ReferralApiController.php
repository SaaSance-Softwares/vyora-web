<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductListResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Referrer;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReferralApiController extends Controller
{
    public function __construct(private ReferralService $referralService) {}

    /**
     * Public endpoint for headless storefront to log a referral link visit (?ref=CODE).
     */
    public function trackVisit(Request $request)
    {
        $request->validate([
            'referral_code' => 'required|string|max:32',
            'landing_url' => 'nullable|string|max:1000',
            'session_id' => 'nullable|string|max:128',
        ]);

        $referrer = $this->referralService->recordClick(
            code: $request->input('referral_code'),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
            landingUrl: $request->input('landing_url'),
            sessionId: $request->input('session_id'),
        );

        if (! $referrer) {
            return response()->json(['valid' => false], 200);
        }

        $settings = $this->referralService->getSettings();

        return response()->json([
            'valid' => true,
            'referral_code' => $referrer->referral_code,
            'attribution_days' => $settings['attribution_days'],
        ]);
    }

    /**
     * Authenticated user's Refer & Earn dashboard.
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $settings = $this->referralService->getSettings();
        $referrer = Referrer::where('user_id', $user->id)->first();

        if (! $referrer) {
            return response()->json([
                'program_enabled' => $settings['enabled'],
                'enrolled' => false,
                'status' => null,
                'settings' => [
                    'commission_type' => $settings['commission_type'],
                    'commission_value' => $settings['commission_value'],
                    'payout_threshold' => $settings['payout_threshold'],
                    'return_window_days' => $settings['return_window_days'],
                    'allow_gift_card' => $settings['allow_gift_card'],
                    'allow_coupon' => $settings['allow_coupon'],
                    'allow_cashout' => $settings['allow_cashout'],
                ],
            ]);
        }

        $commissions = $referrer->commissions()
            ->with(['order:id,order_number,status,created_at,delivered_at'])
            ->take(50)
            ->get()
            ->map(function ($c) {
                $daysLeft = null;
                if ($c->status === 'hold_return_window' && $c->eligible_at) {
                    $daysLeft = max(0, (int) now()->diffInDays($c->eligible_at, false));
                }

                return [
                    'id' => $c->id,
                    'order_number' => $c->order?->order_number ?? ('ORD-'.$c->order_id),
                    'order_net_amount' => $c->order_net_amount,
                    'commission_amount' => $c->commission_amount,
                    'status' => $c->status,
                    'delivered_at' => $c->delivered_at?->toIso8601String(),
                    'eligible_at' => $c->eligible_at?->toIso8601String(),
                    'days_until_unlock' => $daysLeft,
                    'unlocked_at' => $c->unlocked_at?->toIso8601String(),
                    'cancellation_reason' => $c->cancellation_reason,
                    'created_at' => $c->created_at?->toIso8601String(),
                ];
            });

        $redemptions = $referrer->redemptions()
            ->take(50)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'amount' => $r->amount,
                'reward_type' => $r->reward_type,
                'payout_method' => $r->payout_method,
                'reward_code' => $r->reward_code,
                'utr_reference' => $r->utr_reference,
                'admin_notes' => $r->admin_notes,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
                'processed_at' => $r->processed_at?->toIso8601String(),
            ]);

        $threshold = $settings['payout_threshold'];
        $progressPct = $threshold > 0
            ? min(100, round(($referrer->available_balance / $threshold) * 100, 1))
            : 100;

        return response()->json([
            'program_enabled' => $settings['enabled'],
            'enrolled' => true,
            'status' => $referrer->status,
            'referral_code' => $referrer->referral_code,
            'code_locked' => $referrer->code_customized_at !== null,
            'tracking_url' => $referrer->tracking_url,
            'stats' => [
                'total_clicks' => $referrer->total_clicks,
                'unique_clicks' => $referrer->unique_clicks,
                'total_purchases' => $referrer->commissions()->where('status', '!=', 'cancelled')->count(),
                'pending_balance' => $referrer->pending_balance,
                'available_balance' => $referrer->available_balance,
                'redeemed_balance' => $referrer->redeemed_balance,
                'lifetime_earned' => round($referrer->available_balance + $referrer->redeemed_balance, 2),
                'payout_threshold' => $threshold,
                'threshold_progress_percent' => $progressPct,
                'can_redeem' => $referrer->status === 'active' && $referrer->available_balance >= $threshold,
            ],
            'settings' => [
                'commission_type' => $referrer->commission_type ?: $settings['commission_type'],
                'commission_value' => $referrer->commission_value !== null ? $referrer->commission_value : $settings['commission_value'],
                'payout_threshold' => $threshold,
                'return_window_days' => $settings['return_window_days'],
                'allow_gift_card' => $settings['allow_gift_card'],
                'allow_coupon' => $settings['allow_coupon'],
                'allow_cashout' => $settings['allow_cashout'],
            ],
            'payout_details' => [
                'upi_id' => $referrer->upi_id,
                'bank_account_name' => $referrer->bank_account_name,
                'bank_account_number' => $this->maskAccountNumber($referrer->bank_account_number),
                'bank_ifsc' => $referrer->bank_ifsc,
                'bank_name' => $referrer->bank_name,
                'is_complete' => ! empty($referrer->upi_id) && ! empty($referrer->bank_account_name) && ! empty($referrer->bank_account_number) && ! empty($referrer->bank_ifsc),
            ],
            'mini_store' => [
                'enabled' => (bool) $referrer->mini_store_enabled,
                'url' => $referrer->mini_store_url,
                'store_title' => $referrer->store_title ?: ($user->name."'s Store"),
                'store_bio' => $referrer->store_bio ?: '',
                'avatar_url' => $referrer->avatar_url ? url($referrer->avatar_url) : null,
                'banner_url' => $referrer->banner_url ? url($referrer->banner_url) : null,
                'category_ids' => $referrer->store_category_ids ?? [],
                'product_ids' => $referrer->store_product_ids ?? [],
            ],
            'commissions' => $commissions,
            'redemptions' => $redemptions,
        ]);
    }

    public function acceptInvite(Request $request)
    {
        $referrer = Referrer::where('user_id', $request->user()->id)->firstOrFail();

        if ($referrer->status !== 'invited') {
            return response()->json(['message' => 'Invite already processed or account is '.$referrer->status], 422);
        }

        $referrer->update([
            'status' => 'active',
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Referral program activated!',
            'referral_code' => $referrer->referral_code,
            'tracking_url' => $referrer->tracking_url,
        ]);
    }

    public function requestAccess(Request $request)
    {
        $request->validate([
            'code' => ['nullable', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'code.regex' => 'Only letters, numbers, hyphens (-), and underscores (_) are allowed.',
        ]);

        $user = $request->user();
        $existing = Referrer::where('user_id', $user->id)->first();
        if ($existing) {
            return response()->json(['message' => 'Referral record already exists with status: '.$existing->status], 422);
        }

        $customCode = $request->input('code');
        if ($customCode) {
            $check = $this->referralService->isCodeAvailable($customCode);
            if (! $check['available']) {
                return response()->json(['message' => $check['message']], 422);
            }
        }

        $referrer = $this->referralService->inviteOrActivateUser($user, 'pending');

        if ($customCode) {
            try {
                $referrer = $this->referralService->updateReferralCode($referrer, $customCode);
            } catch (\InvalidArgumentException $e) {
                $referrer->delete();

                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        return response()->json([
            'message' => 'Your referral application has been submitted for admin approval.',
            'status' => $referrer->status,
            'referral_code' => $referrer->referral_code,
        ], 201);
    }

    public function checkCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $referrer = Referrer::where('user_id', $request->user()->id)->first();
        $result = $this->referralService->isCodeAvailable(
            $request->input('code'),
            $referrer?->id
        );

        return response()->json($result);
    }

    public function updateCode(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'code.regex' => 'Only letters, numbers, hyphens (-), and underscores (_) are allowed.',
        ]);

        $referrer = Referrer::where('user_id', $request->user()->id)->firstOrFail();

        if ($referrer->status !== 'active') {
            return response()->json(['message' => 'Only active referrers can customize their referral code.'], 422);
        }

        try {
            $updated = $this->referralService->updateReferralCode($referrer, $request->input('code'));

            return response()->json([
                'message' => 'Referral code updated to '.$updated->referral_code.'!',
                'referral_code' => $updated->referral_code,
                'tracking_url' => $updated->tracking_url,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function savePayoutDetails(Request $request)
    {
        $validated = $request->validate([
            'upi_id' => 'required|string|max:100',
            'bank_account_name' => 'required|string|max:120',
            'bank_account_number' => 'required|string|max:50',
            'bank_ifsc' => 'required|string|max:20',
            'bank_name' => 'nullable|string|max:100',
        ]);

        $referrer = Referrer::where('user_id', $request->user()->id)->firstOrFail();
        $updated = $this->referralService->savePayoutDetails($referrer, $validated);

        return response()->json([
            'message' => 'UPI and Bank Account details saved successfully.',
            'payout_details' => [
                'upi_id' => $updated->upi_id,
                'bank_account_name' => $updated->bank_account_name,
                'bank_account_number' => $this->maskAccountNumber($updated->bank_account_number),
                'bank_ifsc' => $updated->bank_ifsc,
                'bank_name' => $updated->bank_name,
                'is_complete' => true,
            ],
        ]);
    }

    public function redeem(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'reward_type' => 'required|in:gift_card,coupon,cashout',
            'payout_method' => 'nullable|in:upi,bank',
        ]);

        $referrer = Referrer::where('user_id', $request->user()->id)->firstOrFail();

        try {
            $redemption = $this->referralService->redeemBalance(
                referrer: $referrer,
                amount: (float) $request->input('amount'),
                rewardType: $request->input('reward_type'),
                payoutMethod: $request->input('payout_method'),
            );

            $msg = $redemption->reward_type === 'cashout'
                ? 'Cashout request for ₹'.number_format($redemption->amount, 0).' submitted via '.strtoupper((string) $redemption->payout_method).'. Admin will process it shortly.'
                : 'Successfully converted ₹'.number_format($redemption->amount, 0).' into a '.str_replace('_', ' ', $redemption->reward_type).'!';

            return response()->json([
                'message' => $msg,
                'redemption' => [
                    'id' => $redemption->id,
                    'amount' => $redemption->amount,
                    'reward_type' => $redemption->reward_type,
                    'payout_method' => $redemption->payout_method,
                    'reward_code' => $redemption->reward_code,
                    'status' => $redemption->status,
                    'created_at' => $redemption->created_at?->toIso8601String(),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function miniStoreOptions()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'image'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'image_url' => $c->image_url,
            ]);

        $products = Product::where('is_active', true)
            ->with(['images', 'skus.color', 'categories'])
            ->latest()
            ->take(100)
            ->get();

        return response()->json([
            'categories' => $categories,
            'products' => ProductListResource::collection($products),
        ]);
    }

    public function saveMiniStore(Request $request)
    {
        $request->validate([
            'store_title' => 'required|string|max:120',
            'store_bio' => 'nullable|string|max:500',
            'mini_store_enabled' => 'nullable|boolean',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096', new \App\Rules\SafeMediaFile()],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:6144', new \App\Rules\SafeMediaFile()],
        ]);

        $referrer = Referrer::where('user_id', $request->user()->id)->firstOrFail();

        $dir = public_path('storage/referrals/mini-stores');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $avatarUrl = $referrer->avatar_url;
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = $file->guessExtension() ?: 'jpg';
            $name = 'avatar_'.$referrer->id.'_'.time().'_'.Str::random(6).'.'.$ext;
            $file->move($dir, $name);
            $avatarUrl = 'storage/referrals/mini-stores/'.$name;
        }

        $bannerUrl = $referrer->banner_url;
        if ($request->hasFile('banner')) {
            $file = $request->file('banner');
            $ext = $file->guessExtension() ?: 'jpg';
            $name = 'banner_'.$referrer->id.'_'.time().'_'.Str::random(6).'.'.$ext;
            $file->move($dir, $name);
            $bannerUrl = 'storage/referrals/mini-stores/'.$name;
        }

        $referrer->update([
            'mini_store_enabled' => $request->has('mini_store_enabled') ? $request->boolean('mini_store_enabled') : true,
            'store_title' => trim((string) $request->input('store_title')),
            'store_bio' => trim((string) $request->input('store_bio', '')),
            'avatar_url' => $avatarUrl,
            'banner_url' => $bannerUrl,
            'store_category_ids' => array_values(array_map('intval', $request->input('category_ids', []))),
            'store_product_ids' => array_values(array_map('intval', $request->input('product_ids', []))),
        ]);

        return response()->json([
            'message' => 'Mini Store updated successfully!',
            'mini_store' => [
                'enabled' => (bool) $referrer->mini_store_enabled,
                'url' => $referrer->mini_store_url,
                'store_title' => $referrer->store_title,
                'store_bio' => $referrer->store_bio,
                'avatar_url' => $referrer->avatar_url ? url($referrer->avatar_url) : null,
                'banner_url' => $referrer->banner_url ? url($referrer->banner_url) : null,
                'category_ids' => $referrer->store_category_ids ?? [],
                'product_ids' => $referrer->store_product_ids ?? [],
            ],
        ]);
    }

    private function maskAccountNumber(?string $number): ?string
    {
        if (! $number) {
            return $number;
        }
        $len = strlen($number);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return '****'.substr($number, -4);
    }
}
