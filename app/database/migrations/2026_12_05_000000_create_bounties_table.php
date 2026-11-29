<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bounties', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('points');

            // A household date: the last day the Bounty can be completed.
            $table->date('expires_on')->nullable();

            $table->string('status');
            $table->foreignId('taken_by')->nullable()->constrained('kids');
            $table->timestamp('taken_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('parents')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bounties');
    }
};
