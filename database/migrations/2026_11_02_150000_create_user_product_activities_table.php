<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('user_product_activities')) {
            Schema::create('user_product_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('visitor_token', 100)->nullable()->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('sku_id')->nullable();
                $table->unsignedInteger('view_count')->default(1);
                $table->boolean('added_to_cart')->default(false)->index();
                $table->boolean('purchased')->default(false)->index();
                $table->timestamp('last_viewed_at')->nullable()->index();
                $table->timestamp('cart_added_at')->nullable()->index();
                $table->timestamp('purchased_at')->nullable();
                $table->timestamp('whatsapp_notified_at')->nullable();
                $table->timestamp('meta_event_triggered_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'product_id']);
                $table->index(['visitor_token', 'product_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_product_activities');
    }
};
