<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kids', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('chores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('points');
            $table->integer('missed_penalty')->default(0);
            $table->string('rrule');                 // e.g. FREQ=WEEKLY;BYDAY=TU (no DTSTART)
            $table->date('starts_on');               // DTSTART for the RRULE
            $table->string('due_window');            // same_day | until_next
            $table->string('assignment_mode');       // each | rotation
            $table->json('kid_ids');                 // ordered; for rotation this is the turn order
            $table->string('rotation_period')->nullable(); // per_occurrence | per_week
            $table->date('rotation_anchor')->nullable();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kid_id')->constrained()->cascadeOnDelete();
            $table->date('household_date');
            $table->dateTime('due_at')->nullable(); // UTC; null = never closes
            $table->string('status')->default('open'); // open | completed | missed
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['chore_id', 'kid_id', 'household_date']);
            $table->index(['status', 'due_at']);
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kid_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points');
            $table->string('reason'); // task_completed | task_uncompleted | missed_penalty | correction | ...
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('rollovers', function (Blueprint $table) {
            $table->date('household_date')->primary(); // the household date this Rollover opened
            $table->timestamp('processed_at')->useCurrent();
        });
    }
};
