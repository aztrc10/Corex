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
        Schema::table('reports', function (Blueprint $table) {
            // The judge's rating a reporter gave a Codeforces or AtCoder problem outside the catalog. Only a
            // suggestion: the candidate inbox shows the median, and the admin confirms it on approval.
            $table->unsignedSmallInteger('problem_rating')->nullable()->after('problem_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('problem_rating');
        });
    }
};
