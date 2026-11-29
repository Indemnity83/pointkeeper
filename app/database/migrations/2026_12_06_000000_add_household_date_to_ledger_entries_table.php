<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The household date a Perfect Day entry is for; null on every other entry. */
    public function up(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->date('household_date')->nullable();
            $table->index(['kid_id', 'household_date']);
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropIndex(['kid_id', 'household_date']);
            $table->dropColumn('household_date');
        });
    }
};
