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
        Schema::table('problems', function (Blueprint $table) {
            // The judge's own rating, on its own scale: the Codeforces rating or the AtCoder Problems estimate.
            // Null for judges without one; `difficulty` stays the cross-judge scale.
            $table->unsignedSmallInteger('rating')->nullable()->after('difficulty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('rating');
        });
    }
};
