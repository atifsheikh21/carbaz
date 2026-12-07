<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part Help posts a user has saved with the heart button.
     */
    public function up(): void
    {
        if (Schema::hasTable('car_part_request_saves')) {
            return;
        }

        Schema::create('car_part_request_saves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_part_request_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
            $table->unique(['car_part_request_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_part_request_saves');
    }
};
