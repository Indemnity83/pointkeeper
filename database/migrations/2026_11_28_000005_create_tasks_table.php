<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_id')->constrained();
            $table->foreignId('kid_id')->constrained();
            $table->date('household_date');

            // Snapshots of the Chore's values when the Task was generated.
            $table->unsignedInteger('points');
            $table->unsignedInteger('missed_penalty');
            // Set when a late Rollover (downtime) closed the Task as Missed without its Missed Penalty.
            $table->boolean('penalty_waived')->default(false);

            $table->string('status');
            $table->timestamp('due_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('missed_at')->nullable();
            $table->timestamps();

            $table->unique(['chore_id', 'kid_id', 'household_date']);
            $table->index(['household_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
