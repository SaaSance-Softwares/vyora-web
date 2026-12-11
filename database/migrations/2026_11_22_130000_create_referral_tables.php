<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('referrers')) {
            Schema::create('referrers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('referral_code', 32)->unique();
            $table->string('status', 24)->default('invited'); // invited, pending, active, suspended
            $table->string('commission_type', 24)->nullable(); // percentage, flat (null = use global)
            $table->decimal('commission_value', 10, 2)->nullable();
            $table->unsignedBigInteger('total_clicks')->default(0);
            $table->unsignedBigInteger('unique_clicks')->default(0);
            $table->decimal('pending_balance', 12, 2)->default(0);
            $table->decimal('available_balance', 12, 2)->default(0);
            $table->decimal('redeemed_balance', 12, 2)->default(0);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            });
        }

        if (! Schema::hasTable('referral_clicks')) {
            Schema::create('referral_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('referrers')->cascadeOnDelete();
            $table->string('ip_hash', 64);
            $table->string('user_agent_hash', 64)->nullable();
            $table->string('landing_url', 1000)->nullable();
            $table->string('session_id', 128)->nullable();
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['referrer_id', 'ip_hash', 'created_at']);
            });
        }

        if (! Schema::hasTable('referral_commissions')) {
            Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('referrers')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('order_net_amount', 12, 2)->default(0);
            $table->string('commission_type', 24)->default('percentage');
            $table->decimal('commission_rate', 10, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending'); // pending, hold_return_window, available, cancelled
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('eligible_at')->nullable();
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'eligible_at']);
            $table->index(['referrer_id', 'status']);
            });
        }

        if (! Schema::hasTable('referral_redemptions')) {
            Schema::create('referral_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('referrers')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reward_type', 24); // gift_card, coupon
            $table->foreignId('gift_card_id')->nullable()->constrained('gift_cards')->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('reward_code', 64)->nullable();
            $table->string('status', 24)->default('completed');
            $table->timestamps();

            $table->index(['referrer_id', 'created_at']);
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'referrer_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('referrer_id')->nullable()->after('coupon_code')->constrained('referrers')->nullOnDelete();
                $table->string('referral_code_used', 32)->nullable()->after('referrer_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referrer_id');
            $table->dropColumn('referral_code_used');
        });

        Schema::dropIfExists('referral_redemptions');
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('referral_clicks');
        Schema::dropIfExists('referrers');
    }
};
