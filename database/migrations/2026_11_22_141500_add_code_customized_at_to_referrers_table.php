<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referrers') && ! Schema::hasColumn('referrers', 'code_customized_at')) {
            Schema::table('referrers', function (Blueprint $table) {
                $table->timestamp('code_customized_at')->nullable()->after('referral_code');
            });
        }
    }

    public function down(): void
    {
        Schema::table('referrers', function (Blueprint $table) {
            $table->dropColumn('code_customized_at');
        });
    }
};
