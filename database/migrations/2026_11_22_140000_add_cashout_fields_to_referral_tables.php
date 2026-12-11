<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referrers') && ! Schema::hasColumn('referrers', 'upi_id')) {
            Schema::table('referrers', function (Blueprint $table) {
                $table->string('upi_id', 100)->nullable()->after('notes');
                $table->string('bank_account_name', 120)->nullable()->after('upi_id');
                $table->string('bank_account_number', 50)->nullable()->after('bank_account_name');
                $table->string('bank_ifsc', 20)->nullable()->after('bank_account_number');
                $table->string('bank_name', 100)->nullable()->after('bank_ifsc');
            });
        }

        if (Schema::hasTable('referral_redemptions') && ! Schema::hasColumn('referral_redemptions', 'payout_method')) {
            Schema::table('referral_redemptions', function (Blueprint $table) {
                $table->string('payout_method', 24)->nullable()->after('reward_type'); // upi, bank
                $table->json('payout_details')->nullable()->after('payout_method');
                $table->string('utr_reference', 100)->nullable()->after('reward_code');
                $table->string('admin_notes', 500)->nullable()->after('status');
                $table->timestamp('processed_at')->nullable()->after('admin_notes');
            });
        }
    }

    public function down(): void
    {
        Schema::table('referral_redemptions', function (Blueprint $table) {
            $table->dropColumn(['payout_method', 'payout_details', 'utr_reference', 'admin_notes', 'processed_at']);
        });

        Schema::table('referrers', function (Blueprint $table) {
            $table->dropColumn(['upi_id', 'bank_account_name', 'bank_account_number', 'bank_ifsc', 'bank_name']);
        });
    }
};
