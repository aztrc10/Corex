<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pattern_prerequisites', function (Blueprint $table) {
            $table->foreignId('pattern_id')->constrained('patterns')->cascadeOnDelete();
            $table->foreignId('prerequisite_pattern_id')->constrained('patterns')->cascadeOnDelete();

            $table->primary(['pattern_id', 'prerequisite_pattern_id']);
            $table->index('prerequisite_pattern_id');
        });

        // A pattern cannot be its own prerequisite. SQLite (test DB) cannot ALTER TABLE ADD
        // CONSTRAINT, so guard the DB-level CHECK to Postgres; the app layer enforces this too.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE pattern_prerequisites ADD CONSTRAINT pattern_prerequisites_no_self_reference CHECK (pattern_id <> prerequisite_pattern_id)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pattern_prerequisites');
    }
};
