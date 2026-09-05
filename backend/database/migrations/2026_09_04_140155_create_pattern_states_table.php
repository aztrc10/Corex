<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pattern_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pattern_id')->constrained()->cascadeOnDelete();

            // FSRS card state (round-trips with the py-fsrs service).
            $table->double('stability')->nullable();
            $table->double('difficulty')->nullable();
            $table->enum('state', ['learning', 'review', 'relearning'])->default('learning');
            $table->unsignedSmallInteger('step')->nullable();
            $table->timestamp('last_review')->nullable();
            $table->timestamp('next_review_due')->nullable()->index();

            // Cached snapshot for roadmap ordering; recomputed on each report, not the source of truth.
            $table->double('retrievability')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'pattern_id']);
            $table->index(['user_id', 'next_review_due']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pattern_states');
    }
};
