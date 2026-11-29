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
        Schema::create('household_settings', function (Blueprint $table) {
            $table->id();
            $table->string('timezone');
            $table->string('rollover_time', 5);
            $table->unsignedInteger('conversion_rate');
            $table->unsignedInteger('cash_out_minimum');
            $table->unsignedInteger('perfect_day_bonus');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('household_settings');
    }
};
