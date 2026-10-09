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
        Schema::table('users', function (Blueprint $table) {
            // What the user practises for: goal, level, judges, optional judge ratings and the patterns they
            // declared they already know. Null until they answer it; it tailors what the app shows and suggests.
            $table->json('practice')->nullable()->after('has_completed_onboarding');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('practice');
        });
    }
};
