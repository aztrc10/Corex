<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();
            $table->enum('result', ['failed', 'hinted', 'solved', 'easy_solved']);
            // Milliseconds the user spent on the attempt; optional signal for the FSRS optimizer.
            $table->unsignedInteger('review_duration')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'pattern_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
