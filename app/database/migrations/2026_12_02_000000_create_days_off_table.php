<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('days_off', function (Blueprint $table) {
            $table->id();

            // Null means the whole household is off.
            $table->foreignId('kid_id')->nullable()->constrained();

            // An inclusive range of household dates.
            $table->date('starts_on');
            $table->date('ends_on');

            $table->string('note')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('parents')->nullOnDelete();
            $table->timestamps();

            $table->index(['starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('days_off');
    }
};
