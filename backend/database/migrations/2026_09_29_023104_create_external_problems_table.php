<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Judge problems users reported that were not in the catalog. Enough distinct reporters make one a
        // candidate the admin approves into the catalog (problem_id) or rejects. Only recognized judges: a
        // link from any other site cannot be rebuilt safely, so such a report keeps just its title.
        Schema::create('external_problems', function (Blueprint $table) {
            $table->id();
            $table->enum('platform', ['leetcode', 'codeforces', 'atcoder', 'cses']);
            $table->string('external_id', 100);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('problem_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'external_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_problems');
    }
};
