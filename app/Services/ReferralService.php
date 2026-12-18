<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\ReferralClick;
use App\Models\ReferralCommission;
use App\Models\ReferralRedemption;
use App\Models\Referrer;
use App\Models\ReturnRequest;
use App\Models\ThemeSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReferralService
{
    public const SETTINGS_GROUP = 'referral';

    public const DEFAULT_SETTINGS = [
        'referral_enabled' => '1',
        'referral_commission_type' => 'percentage', // percentage | flat
        'referral_commission_value' => '10',
        'referral_payout_threshold' => '500',
        'referral_return_window_days' => '7',
        'referral_attribution_days' => '30',
        'referral_first_order_only' => '1',
        'referral_allow_gift_card' => '1',
        'referral_allow_coupon' => '1',
        'referral_allow_cashout' => '1',
    ];

    public function __construct(private GiftCardService $giftCardService) {}

    public function getSettings(): array
    {
        $rows = ThemeSetting::where('group', self::SETTINGS_GROUP)
            ->pluck('value', 'key')
            ->toArray();

        $merged = array_merge(self::DEFAULT_SETTINGS, $rows);

        return [
            'enabled' => (bool) ((int) $merged['referral_enabled']),
            'commission_type' => in_array($merged['referral_commission_type'], ['percentage', 'flat'], true)
                ? $merged['referral_commission_type']
                : 'percentage',
            'commission_value' => max(0, (float) $merged['referral_commission_value']),
            'payout_threshold' => max(1, (float) $merged['referral_payout_threshold']),
            'return_window_days' => max(0, (int) $merged['referral_return_window_days']),
            'attribution_days' => max(1, (int) $merged['referral_attribution_days']),
            'first_order_only' => (bool) ((int) $merged['referral_first_order_only']),
            'allow_gift_card' => (bool) ((int) $merged['referral_allow_gift_card']),
            'allow_coupon' => (bool) ((int) $merged['referral_allow_coupon']),
            'allow_cashout' => (bool) ((int) $merged['referral_allow_cashout']),
        ];
    }

    public function updateSettings(array $data): void
    {
        $map = [
            'referral_enabled' => ! empty($data['enabled']) ? '1' : '0',
            'referral_commission_type' => $data['commission_type'] ?? 'percentage',
            'referral_commission_value' => (string) ($data['commission_value'] ?? 10),
            'referral_payout_threshold' => (string) ($data['payout_threshold'] ?? 500),
            'referral_return_window_days' => (string) ($data['return_window_days'] ?? 7),
            'referral_attribution_days' => (string) ($data['attribution_days'] ?? 30),
            'referral_first_order_only' => ! empty($data['first_order_only']) ? '1' : '0',
            'referral_allow_gift_card' => ! empty($data['allow_gift_card']) ? '1' : '0',
            'referral_allow_coupon' => ! empty($data['allow_coupon']) ? '1' : '0',
            'referral_allow_cashout' => ! empty($data['allow_cashout']) ? '1' : '0',
        ];

        foreach ($map as $key => $value) {
            ThemeSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => self::SETTINGS_GROUP]
            );
        }
    }

    public function generateUniqueCode(User $user): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $user->name));
        $prefix = substr($prefix ?: 'VYORA', 0, 5);

        do {
            $code = $prefix.strtoupper(Str::random(4));
        } while (Referrer::where('referral_code', $code)->exists());

        return $code;
    }

    public function validateAndNormalizeCustomCode(string $rawCode): string
    {
        $normalized = strtoupper(trim($rawCode));

        if (strlen($normalized) < 4 || strlen($normalized) > 20) {
            throw new \InvalidArgumentException('Referral code must be between 4 and 20 characters.');
        }

        if (! preg_match('/^[A-Z0-9_-]+$/', $normalized)) {
            throw new \InvalidArgumentException('Only letters, numbers, hyphens (-), and underscores (_) are allowed.');
        }

        $reserved = ['ADMIN', 'VYORA', 'SUPPORT', 'HELP', 'API', 'LOGIN', 'REGISTER', 'CHECKOUT', 'CART', 'SHOP', 'ORDERS', 'ACCOUNT', 'REFERRAL', 'REFER', 'SYSTEM'];
        if (in_array($normalized, $reserved, true)) {
            throw new \InvalidArgumentException('This referral code is reserved. Please choose another.');
        }

        return $normalized;
    }

    public function isCodeAvailable(string $rawCode, ?int $ignoreReferrerId = null): array
    {
        try {
            $normalized = $this->validateAndNormalizeCustomCode($rawCode);
        } catch (\InvalidArgumentException $e) {
            return [
                'valid' => false,
                'available' => false,
                'code' => strtoupper(trim($rawCode)),
                'message' => $e->getMessage(),
            ];
        }

        $query = Referrer::where('referral_code', $normalized);
        if ($ignoreReferrerId) {
            $query->where('id', '!=', $ignoreReferrerId);
        }

        $exists = $query->exists();

        return [
            'valid' => true,
            'available' => ! $exists,
            'code' => $normalized,
            'message' => $exists ? 'This referral code is already taken.' : 'Great! This referral code is available.',
        ];
    }

    public function updateReferralCode(Referrer $referrer, string $rawCode): Referrer
    {
        $normalized = $this->validateAndNormalizeCustomCode($rawCode);

        return DB::transaction(function () use ($referrer, $normalized) {
            $lockedReferrer = Referrer::where('id', $referrer->id)->lockForUpdate()->firstOrFail();

            if ($lockedReferrer->code_customized_at !== null) {
                throw new \InvalidArgumentException('Your referral code has already been customized and is permanently locked.');
            }

            $exists = Referrer::where('referral_code', $normalized)
                ->where('id', '!=', $lockedReferrer->id)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new \InvalidArgumentException('This referral code is already taken.');
            }

            $lockedReferrer->update([
                'referral_code' => $normalized,
                'code_customized_at' => now(),
            ]);

            return $lockedReferrer->fresh();
        });
    }

    public function inviteOrActivateUser(
        User $user,
        string $status = 'invited',
        ?string $commissionType = null,
        ?float $commissionValue = null,
        ?string $notes = null
    ): Referrer {
        $existing = Referrer::where('user_id', $user->id)->first();
        if ($existing) {
            $updates = [
                'status' => $status,
                'commission_type' => $commissionType,
                'commission_value' => $commissionValue,
                'notes' => $notes ?? $existing->notes,
            ];
            if ($status === 'invited' && ! $existing->invited_at) {
                $updates['invited_at'] = now();
            }
            if ($status === 'active' && ! $existing->approved_at) {
                $updates['approved_at'] = now();
            }
            $existing->update($updates);

            return $existing->fresh();
        }

        return Referrer::create([
            'user_id' => $user->id,
            'referral_code' => $this->generateUniqueCode($user),
            'status' => $status,
            'commission_type' => $commissionType,
            'commission_value' => $commissionValue,
            'invited_at' => $status === 'invited' ? now() : null,
            'approved_at' => $status === 'active' ? now() : null,
            'notes' => $notes,
        ]);
    }

    public function recordClick(
        string $code,
        ?string $ip,
        ?string $userAgent,
        ?string $landingUrl = null,
        ?string $sessionId = null
    ): ?Referrer {
        $settings = $this->getSettings();
        if (! $settings['enabled']) {
            return null;
        }

        $referrer = Referrer::where('referral_code', strtoupper(trim($code)))
            ->where('status', 'active')
            ->first();

        if (! $referrer) {
            return null;
        }

        $ua = strtolower((string) $userAgent);
        $isBot = empty($ua) || preg_match('/bot|crawl|spider|slurp|gptbot|claudebot|ccbot|anthropic|perplexity|bytespider|scrapy|curl|wget|python-requests|headlesschrome/', $ua);
        if ($isBot) {
            return $referrer;
        }

        $ipHash = hash('sha256', ($ip ?: 'unknown').'|'.config('app.key'));
        $uaHash = $userAgent ? hash('sha256', $userAgent) : null;

        $isUniqueToday = ! ReferralClick::where('referrer_id', $referrer->id)
            ->where('ip_hash', $ipHash)
            ->where('created_at', '>=', now()->startOfDay())
            ->exists();

        ReferralClick::create([
            'referrer_id' => $referrer->id,
            'ip_hash' => $ipHash,
            'user_agent_hash' => $uaHash,
            'landing_url' => $landingUrl ? Str::limit($landingUrl, 1000, '') : null,
            'session_id' => $sessionId ? Str::limit($sessionId, 128, '') : null,
            'created_at' => now(),
        ]);

        $referrer->increment('total_clicks');
        if ($isUniqueToday) {
            $referrer->increment('unique_clicks');
        }

        return $referrer;
    }

    public function attributeOrder(Order $order, ?string $refCode): ?ReferralCommission
    {
        if (! $refCode) {
            return null;
        }

        $settings = $this->getSettings();
        if (! $settings['enabled']) {
            return null;
        }

        $referrer = Referrer::where('referral_code', strtoupper(trim($refCode)))
            ->where('status', 'active')
            ->with('user')
            ->first();

        if (! $referrer) {
            return null;
        }

        // Prevent self-referral by user_id, email, or phone
        if ($order->user_id && (int) $order->user_id === (int) $referrer->user_id) {
            return null;
        }

        $buyer = $order->user_id ? User::find($order->user_id) : null;
        $order->loadMissing('shippingAddress');
        $buyerEmail = $buyer?->email ?: $order->shippingAddress?->email;
        $buyerPhone = $buyer?->phone ?: $order->shippingAddress?->phone;

        if ($referrer->user) {
            if ($buyerEmail && $referrer->user->email && strcasecmp($buyerEmail, $referrer->user->email) === 0) {
                return null;
            }
            $normBuyerPhone = $buyerPhone ? preg_replace('/\D+/', '', (string) $buyerPhone) : '';
            $normRefPhone = $referrer->user->phone ? preg_replace('/\D+/', '', (string) $referrer->user->phone) : '';
            if ($normBuyerPhone !== '' && $normRefPhone !== '' && $normBuyerPhone === $normRefPhone) {
                return null;
            }
        }

        // First-order-only check
        if ($settings['first_order_only'] && $order->user_id) {
            $hasPriorOrder = Order::where('user_id', $order->user_id)
                ->where('id', '!=', $order->id)
                ->whereNotIn('status', ['cancelled', 'failed'])
                ->exists();

            if ($hasPriorOrder) {
                return null;
            }
        }

        // Net item amount (excluding shipping and tax)
        $netAmount = max(0, (float) $order->total_amount - (float) ($order->shipping_amount ?? 0) - (float) ($order->tax_amount ?? 0));
        if ($netAmount <= 0) {
            return null;
        }

        $commType = $referrer->commission_type ?: $settings['commission_type'];
        $commRate = $referrer->commission_value !== null ? (float) $referrer->commission_value : $settings['commission_value'];

        $commAmount = $commType === 'flat'
            ? min($commRate, $netAmount)
            : round($netAmount * ($commRate / 100), 2);

        if ($commAmount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($order, $referrer, $netAmount, $commType, $commRate, $commAmount) {
            if (ReferralCommission::where('order_id', $order->id)->exists()) {
                return null;
            }

            Order::withoutEvents(function () use ($order, $referrer) {
                $order->update([
                    'referrer_id' => $referrer->id,
                    'referral_code_used' => $referrer->referral_code,
                ]);
            });

            $commission = ReferralCommission::create([
                'referrer_id' => $referrer->id,
                'order_id' => $order->id,
                'referred_user_id' => $order->user_id,
                'order_net_amount' => $netAmount,
                'commission_type' => $commType,
                'commission_rate' => $commRate,
                'commission_amount' => $commAmount,
                'status' => 'pending',
            ]);

            Referrer::where('id', $referrer->id)->increment('pending_balance', $commAmount);

            return $commission;
        });
    }

    public function handleOrderStateChange(Order $order): void
    {
        $commission = ReferralCommission::where('order_id', $order->id)->first();
        if (! $commission) {
            return;
        }

        $statusLower = strtolower((string) $order->status);

        // Cancelled / Refunded / Failed orders cancel pending/held commissions
        if (in_array($statusLower, ['cancelled', 'canceled', 'refunded', 'failed', 'returned'], true)) {
            $this->cancelCommission($commission, 'Order status changed to '.$order->status);

            return;
        }

        // Delivered order enters return-window hold
        if (($order->delivered_at || $statusLower === 'delivered') && $commission->status === 'pending') {
            $settings = $this->getSettings();
            $deliveredAt = $order->delivered_at ? Carbon::parse($order->delivered_at) : now();
            $eligibleAt = $deliveredAt->copy()->addDays($settings['return_window_days']);

            $commission->update([
                'status' => 'hold_return_window',
                'delivered_at' => $deliveredAt,
                'eligible_at' => $eligibleAt,
            ]);
        }
    }

    public function handleReturnRequestChange(ReturnRequest $returnRequest): void
    {
        $commission = ReferralCommission::where('order_id', $returnRequest->order_id)->first();
        if (! $commission || $commission->status === 'cancelled' || $commission->status === 'available') {
            return;
        }

        $statusLower = strtolower((string) $returnRequest->status);

        if (in_array($statusLower, ['completed', 'refunded', 'approved'], true) && strtolower((string) ($returnRequest->type ?? 'return')) === 'return') {
            if ($statusLower === 'completed' || $statusLower === 'refunded') {
                $this->cancelCommission($commission, 'Order returned/refunded (Return #'.$returnRequest->id.')');
            }
        }
    }

    public function cancelCommission(ReferralCommission $commission, string $reason): void
    {
        if ($commission->status === 'cancelled') {
            return;
        }

        DB::transaction(function () use ($commission, $reason) {
            $locked = ReferralCommission::where('id', $commission->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'cancelled') {
                return;
            }

            $referrer = Referrer::where('id', $locked->referrer_id)->lockForUpdate()->first();
            if ($referrer) {
                if (in_array($locked->status, ['pending', 'hold_return_window'], true)) {
                    $referrer->pending_balance = max(0, $referrer->pending_balance - $locked->commission_amount);
                } elseif ($locked->status === 'available') {
                    $referrer->available_balance = max(0, $referrer->available_balance - $locked->commission_amount);
                }
                $referrer->save();
            }

            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => Str::limit($reason, 250),
            ]);
        });
    }

    public function unlockEligibleCommissions(): int
    {
        $candidates = ReferralCommission::where('status', 'hold_return_window')
            ->whereNotNull('eligible_at')
            ->where('eligible_at', '<=', now())
            ->get();

        $unlockedCount = 0;

        foreach ($candidates as $commission) {
            // Do not unlock if there is an active/open return or exchange request
            $hasOpenReturn = ReturnRequest::where('order_id', $commission->order_id)
                ->whereNotIn('status', ['rejected', 'cancelled', 'closed'])
                ->exists();

            if ($hasOpenReturn) {
                continue;
            }

            try {
                DB::transaction(function () use ($commission, &$unlockedCount) {
                    $locked = ReferralCommission::where('id', $commission->id)->lockForUpdate()->first();
                    if (! $locked || $locked->status !== 'hold_return_window') {
                        return;
                    }

                    $referrer = Referrer::where('id', $locked->referrer_id)->lockForUpdate()->first();
                    if (! $referrer) {
                        return;
                    }

                    $referrer->pending_balance = max(0, $referrer->pending_balance - $locked->commission_amount);
                    $referrer->available_balance = $referrer->available_balance + $locked->commission_amount;
                    $referrer->save();

                    $locked->update([
                        'status' => 'available',
                        'unlocked_at' => now(),
                    ]);

                    $unlockedCount++;
                });
            } catch (\Throwable $e) {
                Log::error('Failed to unlock referral commission #'.$commission->id.': '.$e->getMessage());
            }
        }

        return $unlockedCount;
    }

    public function savePayoutDetails(Referrer $referrer, array $data): Referrer
    {
        $rawAccountNumber = trim((string) $data['bank_account_number']);
        $accountNumber = (str_contains($rawAccountNumber, '****') && ! empty($referrer->bank_account_number))
            ? $referrer->bank_account_number
            : $rawAccountNumber;

        $referrer->update([
            'upi_id' => trim((string) $data['upi_id']),
            'bank_account_name' => trim((string) $data['bank_account_name']),
            'bank_account_number' => $accountNumber,
            'bank_ifsc' => strtoupper(trim((string) $data['bank_ifsc'])),
            'bank_name' => trim((string) ($data['bank_name'] ?? '')),
        ]);

        return $referrer->fresh();
    }

    public function redeemBalance(Referrer $referrer, float $amount, string $rewardType, ?string $payoutMethod = null): ReferralRedemption
    {
        $settings = $this->getSettings();
        $threshold = $settings['payout_threshold'];

        if ($rewardType === 'gift_card' && ! $settings['allow_gift_card']) {
            throw new \InvalidArgumentException('Gift card conversion is currently disabled.');
        }
        if ($rewardType === 'coupon' && ! $settings['allow_coupon']) {
            throw new \InvalidArgumentException('Coupon conversion is currently disabled.');
        }
        if ($rewardType === 'cashout' && ! $settings['allow_cashout']) {
            throw new \InvalidArgumentException('UPI / Bank cashout is currently disabled.');
        }
        if ($amount < $threshold) {
            throw new \InvalidArgumentException('Minimum redemption amount is ₹'.number_format($threshold, 0).'.');
        }

        return DB::transaction(function () use ($referrer, $amount, $rewardType, $payoutMethod) {
            $lockedReferrer = Referrer::where('id', $referrer->id)->lockForUpdate()->firstOrFail();

            if ($lockedReferrer->status !== 'active') {
                throw new \InvalidArgumentException('Your referral account is not active.');
            }
            if ($lockedReferrer->available_balance < $amount) {
                throw new \InvalidArgumentException('Insufficient available referral balance.');
            }

            if ($rewardType === 'cashout') {
                if (
                    empty($lockedReferrer->upi_id) ||
                    empty($lockedReferrer->bank_account_name) ||
                    empty($lockedReferrer->bank_account_number) ||
                    empty($lockedReferrer->bank_ifsc)
                ) {
                    throw new \InvalidArgumentException('Please save both your UPI ID and Bank Account details before requesting a cashout.');
                }

                $method = in_array($payoutMethod, ['upi', 'bank'], true) ? $payoutMethod : 'upi';

                // Reserve amount from available_balance; redeemed_balance increments once admin marks paid
                $lockedReferrer->available_balance -= $amount;
                $lockedReferrer->save();

                return ReferralRedemption::create([
                    'referrer_id' => $lockedReferrer->id,
                    'amount' => $amount,
                    'reward_type' => 'cashout',
                    'payout_method' => $method,
                    'payout_details' => [
                        'upi_id' => $lockedReferrer->upi_id,
                        'bank_account_name' => $lockedReferrer->bank_account_name,
                        'bank_account_number' => $lockedReferrer->bank_account_number,
                        'bank_ifsc' => $lockedReferrer->bank_ifsc,
                        'bank_name' => $lockedReferrer->bank_name,
                    ],
                    'status' => 'pending_payout',
                ]);
            }

            $lockedReferrer->available_balance -= $amount;
            $lockedReferrer->redeemed_balance += $amount;
            $lockedReferrer->save();

            $giftCardId = null;
            $couponId = null;
            $rewardCode = null;

            if ($rewardType === 'gift_card') {
                $giftCard = $this->giftCardService->createDirectCard(
                    amount: $amount,
                    createdBy: $lockedReferrer->user_id,
                    assignedTo: $lockedReferrer->user_id
                );
                $giftCardId = $giftCard->id;
                $rewardCode = $giftCard->plain_code;
            } else {
                $code = 'REF-'.strtoupper(Str::random(8));
                $coupon = Coupon::create([
                    'code' => $code,
                    'name' => 'Referral Reward ₹'.number_format($amount, 0),
                    'type' => 'fixed',
                    'channel' => 'online',
                    'discount_amount' => $amount,
                    'is_active' => true,
                    'is_default_magic' => false,
                    'show_on_product_page' => false,
                    'show_on_checkout_page' => false,
                    'starts_at' => now(),
                    'expires_at' => now()->addDays(90),
                    'usage_limit' => 1,
                    'usage_limit_per_user' => 1,
                    'can_combine' => true,
                ]);
                $couponId = $coupon->id;
                $rewardCode = $coupon->code;
            }

            return ReferralRedemption::create([
                'referrer_id' => $lockedReferrer->id,
                'amount' => $amount,
                'reward_type' => $rewardType,
                'gift_card_id' => $giftCardId,
                'coupon_id' => $couponId,
                'reward_code' => $rewardCode,
                'status' => 'completed',
            ]);
        });
    }

    public function processCashout(ReferralRedemption $redemption, string $action, ?string $utrReference = null, ?string $notes = null): ReferralRedemption
    {
        return DB::transaction(function () use ($redemption, $action, $utrReference, $notes) {
            $locked = ReferralRedemption::where('id', $redemption->id)->lockForUpdate()->firstOrFail();

            if ($locked->reward_type !== 'cashout' || $locked->status !== 'pending_payout') {
                throw new \InvalidArgumentException('This cashout request has already been processed.');
            }

            $referrer = Referrer::where('id', $locked->referrer_id)->lockForUpdate()->firstOrFail();

            if ($action === 'paid') {
                if (empty(trim((string) $utrReference))) {
                    throw new \InvalidArgumentException('Please enter the UTR / Transaction reference number.');
                }

                $referrer->redeemed_balance += $locked->amount;
                $referrer->save();

                $locked->update([
                    'status' => 'paid',
                    'utr_reference' => trim((string) $utrReference),
                    'reward_code' => trim((string) $utrReference),
                    'admin_notes' => $notes,
                    'processed_at' => now(),
                ]);
            } elseif ($action === 'reject') {
                // Refund reserved amount back to available_balance
                $referrer->available_balance += $locked->amount;
                $referrer->save();

                $locked->update([
                    'status' => 'rejected',
                    'admin_notes' => $notes ?: 'Rejected by admin',
                    'processed_at' => now(),
                ]);
            } else {
                throw new \InvalidArgumentException('Invalid cashout action.');
            }

            return $locked->fresh();
        });
    }
}
