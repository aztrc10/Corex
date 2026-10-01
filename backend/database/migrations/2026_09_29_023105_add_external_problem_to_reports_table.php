<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // A report names its problem in one of three ways: a catalog problem, a recognized judge problem
            // outside the catalog, or only a title the user typed. Neither reference cascades: reports are
            // the user's history.
            $table->foreignId('problem_id')->nullable()->change();
            $table->foreignId('external_problem_id')->nullable()->after('problem_id')->constrained();
            $table->string('problem_title', 150)->nullable()->after('external_problem_id');

            // Candidate counting groups reports by external problem.
            $table->index(['external_problem_id', 'user_id']);
        });
    }

    public function down(): void
    {
        // `problem_id` stays nullable: reports on problems outside the catalog have none, and making it
        // required again would fail on them (or need deleting user history, which reports never allow).
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['external_problem_id', 'user_id']);
            $table->dropConstrainedForeignId('external_problem_id');
            $table->dropColumn('problem_title');
        });
    }
};
