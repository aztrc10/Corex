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
        Schema::table('pattern_states', function (Blueprint $table) {
            // The date FSRS gave when an upcoming interview moved the review earlier; null otherwise. Leaving the
            // interview mode puts the review back on it, so the interview leaves no trace on the schedule.
            $table->timestamp('natural_due')->nullable()->after('next_review_due');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pattern_states', function (Blueprint $table) {
            $table->dropColumn('natural_due');
        });
    }
};
