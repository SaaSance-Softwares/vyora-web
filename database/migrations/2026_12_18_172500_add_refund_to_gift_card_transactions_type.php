<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gift_card_transactions') || ! Schema::hasColumn('gift_card_transactions', 'type')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE `gift_card_transactions` MODIFY COLUMN `type` ENUM('purchase', 'redemption', 'assignment', 'withdrawal', 'creation', 'refund') NOT NULL");
        } else {
            Schema::table('gift_card_transactions', function (Blueprint $table) {
                $table->string('type', 50)->change();
            });
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive to preserve existing 'refund' records.
    }
};
