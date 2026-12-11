<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referrers') && ! Schema::hasColumn('referrers', 'mini_store_enabled')) {
            Schema::table('referrers', function (Blueprint $table) {
                $table->boolean('mini_store_enabled')->default(true)->after('bank_name');
                $table->string('store_title', 120)->nullable()->after('mini_store_enabled');
                $table->string('store_bio', 500)->nullable()->after('store_title');
                $table->string('avatar_url', 500)->nullable()->after('store_bio');
                $table->string('banner_url', 500)->nullable()->after('avatar_url');
                $table->json('store_category_ids')->nullable()->after('banner_url');
                $table->json('store_product_ids')->nullable()->after('store_category_ids');
            });
        }
    }

    public function down(): void
    {
        Schema::table('referrers', function (Blueprint $table) {
            $table->dropColumn([
                'mini_store_enabled',
                'store_title',
                'store_bio',
                'avatar_url',
                'banner_url',
                'store_category_ids',
                'store_product_ids',
            ]);
        });
    }
};
