<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferralSystemTest extends TestCase
{
    private ReferralService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();
        $this->service = app(ReferralService::class);
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('referral_redemptions');
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('referral_clicks');
        Schema::dropIfExists('referrers');
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_statuses');
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('theme_settings');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('theme_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_image')->nullable();
            $table->boolean('is_home')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->nullable();
            $table->string('order_number')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('order_status_id')->nullable();
            $table->string('status')->default('pending');
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('shipping_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('coupon_code')->nullable();
            $table->unsignedBigInteger('referrer_id')->nullable();
            $table->string('referral_code_used', 32)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->nullable();
            $table->foreignId('order_id');
            $table->foreignId('user_id')->nullable();
            $table->string('type')->default('return');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->nullable();
            $table->string('card_number')->unique();
            $table->text('code');
            $table->string('share_token')->unique();
            $table->decimal('amount', 12, 2);
            $table->decimal('used_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->string('status')->default('active');
            $table->string('type')->default('direct');
            $table->foreignId('created_by')->nullable();
            $table->foreignId('purchased_by')->nullable();
            $table->foreignId('assigned_to')->nullable();
            $table->foreignId('purchase_order_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_card_id');
            $table->foreignId('order_id')->nullable();
            $table->foreignId('performed_by')->nullable();
            $table->string('type');
            $table->decimal('amount_used', 12, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamp('transaction_date')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name')->nullable();
            $table->string('type');
            $table->string('channel')->default('online');
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default_magic')->default(false);
            $table->boolean('show_on_product_page')->default(false);
            $table->boolean('show_on_checkout_page')->default(false);
            $table->boolean('is_milestone')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_user')->nullable();
            $table->integer('times_used')->default(0);
            $table->boolean('can_combine')->default(true);
            $table->timestamps();
        });

        Schema::create('referrers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->string('referral_code', 32)->unique();
            $table->timestamp('code_customized_at')->nullable();
            $table->string('status', 24)->default('invited');
            $table->string('commission_type', 24)->nullable();
            $table->decimal('commission_value', 10, 2)->nullable();
            $table->unsignedBigInteger('total_clicks')->default(0);
            $table->unsignedBigInteger('unique_clicks')->default(0);
            $table->decimal('pending_balance', 12, 2)->default(0);
            $table->decimal('available_balance', 12, 2)->default(0);
            $table->decimal('redeemed_balance', 12, 2)->default(0);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('upi_id', 100)->nullable();
            $table->string('bank_account_name', 120)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_ifsc', 20)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->boolean('mini_store_enabled')->default(true);
            $table->string('store_title', 120)->nullable();
            $table->string('store_bio', 500)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('banner_url', 500)->nullable();
            $table->json('store_category_ids')->nullable();
            $table->json('store_product_ids')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id');
            $table->string('ip_hash', 64);
            $table->string('user_agent_hash', 64)->nullable();
            $table->string('landing_url', 1000)->nullable();
            $table->string('session_id', 128)->nullable();
            $table->unsignedBigInteger('converted_order_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id');
            $table->foreignId('order_id')->unique();
            $table->foreignId('referred_user_id')->nullable();
            $table->decimal('order_net_amount', 12, 2)->default(0);
            $table->string('commission_type', 24)->default('percentage');
            $table->decimal('commission_rate', 10, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('eligible_at')->nullable();
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id');
            $table->decimal('amount', 12, 2);
            $table->string('reward_type', 24);
            $table->string('payout_method', 24)->nullable();
            $table->json('payout_details')->nullable();
            $table->unsignedBigInteger('gift_card_id')->nullable();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->string('reward_code', 64)->nullable();
            $table->string('utr_reference', 100)->nullable();
            $table->string('status', 24)->default('completed');
            $table->string('admin_notes', 500)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    private function makeActiveReferrer(array $userOverrides = [], array $referrerOverrides = []): Referrer
    {
        $user = User::factory()->create($userOverrides);
        $referrer = $this->service->inviteOrActivateUser($user, 'active');
        if (! empty($referrerOverrides)) {
            $referrer->update($referrerOverrides);
        }

        return $referrer->fresh();
    }

    private function makeOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id' => null,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'Prepaid',
            'total_amount' => 1000,
            'shipping_amount' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
        ], $overrides));
    }

    public function test_self_referral_is_blocked_by_user_id_email_and_phone(): void
    {
        $referrer = $this->makeActiveReferrer([
            'email' => 'creator@vyora.test',
            'phone' => '+919999999999',
        ]);

        // Same user_id
        $order1 = $this->makeOrder(['user_id' => $referrer->user_id]);
        $this->assertNull($this->service->attributeOrder($order1, $referrer->referral_code));

        // Different user_id, same email (case-insensitive)
        $sameEmailUser = User::factory()->create(['email' => 'CREATOR@vyora.test', 'phone' => '+918888888888']);
        $order2 = $this->makeOrder(['user_id' => $sameEmailUser->id]);
        $this->assertNull($this->service->attributeOrder($order2, $referrer->referral_code));

        // Different user_id, same phone
        $samePhoneUser = User::factory()->create(['email' => 'other@vyora.test', 'phone' => '+919999999999']);
        $order3 = $this->makeOrder(['user_id' => $samePhoneUser->id]);
        $this->assertNull($this->service->attributeOrder($order3, $referrer->referral_code));
    }

    public function test_first_order_only_setting_enforced_and_togglable(): void
    {
        $referrer = $this->makeActiveReferrer();
        $buyer = User::factory()->create();

        $firstOrder = $this->makeOrder(['user_id' => $buyer->id, 'total_amount' => 1000]);
        $comm1 = $this->service->attributeOrder($firstOrder, $referrer->referral_code);
        $this->assertNotNull($comm1);

        // Second order blocked while first_order_only = true (default)
        $secondOrder = $this->makeOrder(['user_id' => $buyer->id, 'total_amount' => 1000]);
        $this->assertNull($this->service->attributeOrder($secondOrder, $referrer->referral_code));

        // Turn off first_order_only -> third order succeeds
        $this->service->updateSettings(['enabled' => true, 'first_order_only' => false]);
        $thirdOrder = $this->makeOrder(['user_id' => $buyer->id, 'total_amount' => 1000]);
        $comm3 = $this->service->attributeOrder($thirdOrder, $referrer->referral_code);
        $this->assertNotNull($comm3);
    }

    public function test_historical_commission_rate_is_snapshotted_when_rate_changes(): void
    {
        $referrer = $this->makeActiveReferrer([], [
            'commission_type' => 'percentage',
            'commission_value' => 15,
        ]);

        $order1 = $this->makeOrder(['total_amount' => 2000]);
        $comm1 = $this->service->attributeOrder($order1, $referrer->referral_code);
        $this->assertEquals(300.0, $comm1->commission_amount);

        // Business lowers rate from 15% to 10%
        $referrer->update(['commission_value' => 10]);

        $order2 = $this->makeOrder(['total_amount' => 2000]);
        $comm2 = $this->service->attributeOrder($order2, $referrer->referral_code);
        $this->assertEquals(200.0, $comm2->commission_amount);

        // Older commission remains 300.0
        $this->assertEquals(300.0, $comm1->fresh()->commission_amount);
    }

    public function test_return_window_hold_and_open_return_request_blocks_unlock(): void
    {
        $this->service->updateSettings([
            'enabled' => true,
            'return_window_days' => 7,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        $referrer = $this->makeActiveReferrer();
        $buyer = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $buyer->id, 'total_amount' => 1000]);
        $comm = $this->service->attributeOrder($order, $referrer->referral_code);

        $this->assertEquals('pending', $comm->status);
        $this->assertEquals(100.0, $referrer->fresh()->pending_balance);

        // Deliver order 8 days ago -> enters hold_return_window with eligible_at in the past
        $order->update(['status' => 'delivered', 'delivered_at' => now()->subDays(8)]);
        $this->assertEquals('hold_return_window', $comm->fresh()->status);

        // Create an open return request -> unlockEligibleCommissions must NOT unlock
        $returnReq = ReturnRequest::create([
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'type' => 'return',
            'status' => 'pending',
        ]);

        $this->assertEquals(0, $this->service->unlockEligibleCommissions());
        $this->assertEquals('hold_return_window', $comm->fresh()->status);

        // Reject the return request -> now commission unlocks cleanly
        $returnReq->update(['status' => 'rejected']);
        $this->assertEquals(1, $this->service->unlockEligibleCommissions());

        $comm->refresh();
        $referrer->refresh();
        $this->assertEquals('available', $comm->status);
        $this->assertEquals(0.0, $referrer->pending_balance);
        $this->assertEquals(100.0, $referrer->available_balance);
    }

    public function test_completed_return_and_cancelled_order_cancel_commission(): void
    {
        $referrer = $this->makeActiveReferrer();
        $buyer = User::factory()->create();

        // Cancelled order
        $order1 = $this->makeOrder(['user_id' => $buyer->id, 'total_amount' => 1000]);
        $comm1 = $this->service->attributeOrder($order1, $referrer->referral_code);
        $this->assertEquals(100.0, $referrer->fresh()->pending_balance);

        $order1->update(['status' => 'cancelled']);
        $this->assertEquals('cancelled', $comm1->fresh()->status);
        $this->assertEquals(0.0, $referrer->fresh()->pending_balance);

        // Completed return request
        $buyer2 = User::factory()->create();
        $order2 = $this->makeOrder(['user_id' => $buyer2->id, 'total_amount' => 2000]);
        $comm2 = $this->service->attributeOrder($order2, $referrer->referral_code);
        $this->assertEquals(200.0, $referrer->fresh()->pending_balance);

        ReturnRequest::create([
            'order_id' => $order2->id,
            'user_id' => $buyer2->id,
            'type' => 'return',
            'status' => 'completed',
        ]);

        $this->assertEquals('cancelled', $comm2->fresh()->status);
        $this->assertEquals(0.0, $referrer->fresh()->pending_balance);
    }

    public function test_custom_referral_code_is_one_time_locked_and_validated(): void
    {
        $referrer1 = $this->makeActiveReferrer();
        $referrer2 = $this->makeActiveReferrer();

        // Reserved word rejected
        $checkReserved = $this->service->isCodeAvailable('ADMIN', $referrer1->id);
        $this->assertFalse($checkReserved['available']);

        // Too short rejected
        $checkShort = $this->service->isCodeAvailable('AB', $referrer1->id);
        $this->assertFalse($checkShort['available']);

        // Valid custom code succeeds once
        $updated = $this->service->updateReferralCode($referrer1, 'karan_24');
        $this->assertEquals('KARAN_24', $updated->referral_code);
        $this->assertNotNull($updated->code_customized_at);

        // Duplicate rejected for another user
        $checkDup = $this->service->isCodeAvailable('KARAN_24', $referrer2->id);
        $this->assertFalse($checkDup['available']);

        // Second customization rejected by service
        $this->expectException(\InvalidArgumentException::class);
        $this->service->updateReferralCode($updated, 'NEWCODE');
    }

    public function test_model_guard_prevents_direct_code_change_once_locked(): void
    {
        $referrer = $this->makeActiveReferrer();
        $locked = $this->service->updateReferralCode($referrer, 'MYCODE');

        $this->expectException(\RuntimeException::class);
        $locked->update(['referral_code' => 'HACKED']);
    }

    public function test_redemption_threshold_and_gift_card_coupon_and_cashout_refund(): void
    {
        $referrer = $this->makeActiveReferrer([], ['available_balance' => 1600]);

        // Below ₹500 threshold fails
        try {
            $this->service->redeemBalance($referrer, 400, 'gift_card');
            $this->fail('Expected threshold exception');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('500', $e->getMessage());
        }

        // Gift Card redemption
        $gcRedemption = $this->service->redeemBalance($referrer, 500, 'gift_card');
        $this->assertEquals('completed', $gcRedemption->status);
        $this->assertNotNull($gcRedemption->gift_card_id);
        $this->assertTrue(GiftCard::where('id', $gcRedemption->gift_card_id)->exists());

        // Coupon redemption
        $cpRedemption = $this->service->redeemBalance($referrer->fresh(), 500, 'coupon');
        $this->assertEquals('completed', $cpRedemption->status);
        $this->assertNotNull($cpRedemption->coupon_id);
        $this->assertTrue(Coupon::where('id', $cpRedemption->coupon_id)->exists());

        // Cashout without UPI/Bank details fails
        try {
            $this->service->redeemBalance($referrer->fresh(), 500, 'cashout', 'upi');
            $this->fail('Expected missing payout details exception');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('UPI', $e->getMessage());
        }

        // Save both UPI & Bank details -> request cashout -> reject refunds balance
        $this->service->savePayoutDetails($referrer->fresh(), [
            'upi_id' => 'karan@okaxis',
            'bank_account_name' => 'Karan',
            'bank_account_number' => '1234567890',
            'bank_ifsc' => 'HDFC0001234',
            'bank_name' => 'HDFC',
        ]);

        $cashout1 = $this->service->redeemBalance($referrer->fresh(), 500, 'cashout', 'upi');
        $this->assertEquals('pending_payout', $cashout1->status);
        $this->assertEquals(100.0, $referrer->fresh()->available_balance);

        $this->service->processCashout($cashout1, 'reject', null, 'Invalid UPI');
        $this->assertEquals('rejected', $cashout1->fresh()->status);
        $this->assertEquals(600.0, $referrer->fresh()->available_balance);

        // Request again & mark paid with UTR
        $cashout2 = $this->service->redeemBalance($referrer->fresh(), 500, 'cashout', 'bank');
        $this->service->processCashout($cashout2, 'paid', 'UTR99887766');
        $this->assertEquals('paid', $cashout2->fresh()->status);
        $this->assertEquals('UTR99887766', $cashout2->fresh()->utr_reference);
        $this->assertEquals(100.0, $referrer->fresh()->available_balance);
        $this->assertEquals(1500.0, $referrer->fresh()->redeemed_balance);
    }

    public function test_referral_redirect_sets_plain_cookie_and_ignores_preview_bots(): void
    {
        $referrer = $this->makeActiveReferrer();

        // Preview bot gets 200 OK with og:image and does NOT increment clicks
        $botRes = $this->withHeaders(['User-Agent' => 'WhatsApp/2.23.20'])
            ->get('/r/'.$referrer->referral_code);
        $botRes->assertStatus(200);
        $botRes->assertSee('og:image', false);
        $this->assertEquals(0, $referrer->fresh()->total_clicks);

        // Real visitor gets redirect + plain vyora_ref cookie + click recorded
        $userRes = $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->get('/r/'.$referrer->referral_code);
        $userRes->assertStatus(302);
        $userRes->assertCookie('vyora_ref', $referrer->referral_code, false);
        $this->assertEquals(1, $referrer->fresh()->total_clicks);
    }
}
