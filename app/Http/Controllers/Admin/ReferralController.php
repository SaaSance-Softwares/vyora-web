<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferralCommission;
use App\Models\ReferralRedemption;
use App\Models\Referrer;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(private ReferralService $referralService) {}

    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $query = Referrer::with('user')
            ->withCount([
                'commissions as orders_count' => fn ($q) => $q->where('status', '!=', 'cancelled'),
            ])
            ->latest();

        if ($status && in_array($status, ['invited', 'pending', 'active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('referral_code', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $referrers = $query->paginate(20)->withQueryString();

        $stats = [
            'total_referrers' => Referrer::count(),
            'active_referrers' => Referrer::where('status', 'active')->count(),
            'pending_approvals' => Referrer::where('status', 'pending')->count(),
            'total_clicks' => (int) Referrer::sum('total_clicks'),
            'total_purchases' => ReferralCommission::where('status', '!=', 'cancelled')->count(),
            'pending_commission' => (float) Referrer::sum('pending_balance'),
            'available_commission' => (float) Referrer::sum('available_balance'),
            'redeemed_commission' => (float) Referrer::sum('redeemed_balance'),
        ];

        $statusCounts = [
            'all' => $stats['total_referrers'],
            'active' => $stats['active_referrers'],
            'invited' => Referrer::where('status', 'invited')->count(),
            'pending' => $stats['pending_approvals'],
            'suspended' => Referrer::where('status', 'suspended')->count(),
        ];

        $settings = $this->referralService->getSettings();
        $currencySymbol = ThemeSetting::where('key', 'currency_symbol')->value('value') ?? '₹';

        // Eligible customers who are not yet referrers
        $existingReferrerUserIds = Referrer::pluck('user_id');
        $customers = User::whereNotIn('id', $existingReferrerUserIds)
            ->select('id', 'name', 'email', 'phone')
            ->orderBy('name')
            ->take(200)
            ->get();

        $pendingCashouts = ReferralRedemption::with(['referrer.user:id,name,email,phone'])
            ->where('reward_type', 'cashout')
            ->where('status', 'pending_payout')
            ->latest()
            ->get();

        return view('admin.referrals.index', compact(
            'referrers',
            'stats',
            'statusCounts',
            'settings',
            'currencySymbol',
            'customers',
            'pendingCashouts',
            'status',
            'search'
        ));
    }

    public function invite(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'required|in:invited,active',
            'commission_type' => 'nullable|in:percentage,flat',
            'commission_value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($validated['user_id']);

        $referrer = $this->referralService->inviteOrActivateUser(
            user: $user,
            status: $validated['status'],
            commissionType: $validated['commission_type'] ?: null,
            commissionValue: isset($validated['commission_value']) && $validated['commission_value'] !== '' ? (float) $validated['commission_value'] : null,
            notes: $validated['notes'] ?? null,
        );

        $actionLabel = $validated['status'] === 'active' ? 'activated' : 'invited';

        return back()->with('success', "{$user->name} has been {$actionLabel} to Refer & Earn (Code: {$referrer->referral_code}).");
    }

    public function updateStatus(Request $request, Referrer $referrer)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended,invited',
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'active' && ! $referrer->approved_at) {
            $updates['approved_at'] = now();
        }
        $referrer->update($updates);

        return back()->with('success', "Referrer {$referrer->referral_code} status updated to {$validated['status']}.");
    }

    public function updateCommission(Request $request, Referrer $referrer)
    {
        $validated = $request->validate([
            'commission_type' => 'nullable|in:percentage,flat',
            'commission_value' => 'nullable|numeric|min:0',
        ]);

        $referrer->update([
            'commission_type' => $validated['commission_type'] ?: null,
            'commission_value' => isset($validated['commission_value']) && $validated['commission_value'] !== '' ? (float) $validated['commission_value'] : null,
        ]);

        return back()->with('success', "Custom commission updated for {$referrer->referral_code}.");
    }

    public function show(Referrer $referrer)
    {
        $referrer->load('user');
        $commissions = $referrer->commissions()
            ->with(['order:id,order_number,status,total_amount,delivered_at,created_at', 'referredUser:id,name,email,phone'])
            ->paginate(20, ['*'], 'commissions_page');
        $redemptions = $referrer->redemptions()
            ->paginate(20, ['*'], 'redemptions_page');

        $settings = $this->referralService->getSettings();
        $currencySymbol = ThemeSetting::where('key', 'currency_symbol')->value('value') ?? '₹';

        return view('admin.referrals.show', compact(
            'referrer',
            'commissions',
            'redemptions',
            'settings',
            'currencySymbol'
        ));
    }

    public function settings()
    {
        $settings = $this->referralService->getSettings();
        $currencySymbol = ThemeSetting::where('key', 'currency_symbol')->value('value') ?? '₹';

        return view('admin.referrals.settings', compact('settings', 'currencySymbol'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'commission_type' => 'required|in:percentage,flat',
            'commission_value' => 'required|numeric|min:0',
            'payout_threshold' => 'required|numeric|min:1',
            'return_window_days' => 'required|integer|min:0|max:90',
            'attribution_days' => 'required|integer|min:1|max:365',
        ]);

        $this->referralService->updateSettings([
            'enabled' => $request->boolean('enabled'),
            'commission_type' => $validated['commission_type'],
            'commission_value' => $validated['commission_value'],
            'payout_threshold' => $validated['payout_threshold'],
            'return_window_days' => $validated['return_window_days'],
            'attribution_days' => $validated['attribution_days'],
            'first_order_only' => $request->boolean('first_order_only'),
            'allow_gift_card' => $request->boolean('allow_gift_card'),
            'allow_coupon' => $request->boolean('allow_coupon'),
            'allow_cashout' => $request->boolean('allow_cashout'),
        ]);

        return back()->with('success', 'Refer & Earn settings saved successfully.');
    }

    public function processCashout(Request $request, ReferralRedemption $redemption)
    {
        $validated = $request->validate([
            'action' => 'required|in:paid,reject',
            'utr_reference' => 'nullable|string|max:100',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->referralService->processCashout(
                redemption: $redemption,
                action: $validated['action'],
                utrReference: $validated['utr_reference'] ?? null,
                notes: $validated['admin_notes'] ?? null,
            );

            $msg = $validated['action'] === 'paid'
                ? "Cashout #R{$redemption->id} marked as Paid (UTR: {$validated['utr_reference']})."
                : "Cashout #R{$redemption->id} rejected and ₹{$redemption->amount} refunded to referrer.";

            return back()->with('success', $msg);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unlockNow()
    {
        $count = $this->referralService->unlockEligibleCommissions();

        return back()->with('success', "Processed return-window check: {$count} commission(s) unlocked.");
    }
}
