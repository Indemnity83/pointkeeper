<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('points');
            $table->unsignedInteger('missed_penalty')->default(0);

            // An RRULE without DTSTART (e.g. FREQ=WEEKLY;BYDAY=TU); starts_on is its DTSTART.
            $table->string('rrule');
            $table->date('starts_on');

            $table->string('due_window');
            $table->string('assignment_mode');
            $table->string('rotation_period')->nullable();
            $table->date('rotation_anchor')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chore_kid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kid_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->unique(['chore_id', 'kid_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chore_kid');
        Schema::dropIfExists('chores');
    }
};
