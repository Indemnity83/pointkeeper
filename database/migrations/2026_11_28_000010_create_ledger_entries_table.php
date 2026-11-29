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
            $table->foreignId('task_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('bounty_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->text('note')->nullable();

            // The household date a Perfect Day entry is for; null on every other entry.
            $table->date('household_date')->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['kid_id', 'household_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
