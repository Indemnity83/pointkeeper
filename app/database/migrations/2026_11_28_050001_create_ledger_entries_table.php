<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kid_id')->constrained();
            $table->integer('points');
            $table->string('reason');

            // Foreign keys to tasks, bounties and parents are added by the
            // tickets that create those tables.
            $table->unsignedBigInteger('task_id')->nullable()->index();
            $table->unsignedBigInteger('bounty_id')->nullable()->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();

            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
