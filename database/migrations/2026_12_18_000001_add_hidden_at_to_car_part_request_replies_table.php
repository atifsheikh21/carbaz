<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an admin move a reported Part Help reply to the trash (hidden from the
 * website) instead of deleting it, so it can be restored later.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('car_part_request_replies') || Schema::hasColumn('car_part_request_replies', 'hidden_at')) {
            return;
        }

        Schema::table('car_part_request_replies', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('offer_price');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('car_part_request_replies') && Schema::hasColumn('car_part_request_replies', 'hidden_at')) {
            Schema::table('car_part_request_replies', function (Blueprint $table) {
                $table->dropColumn('hidden_at');
            });
        }
    }
};
