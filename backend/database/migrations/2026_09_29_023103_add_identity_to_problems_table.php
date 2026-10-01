<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            // The judge problem this catalog entry is, derived from its link: a recognized judge with its id,
            // `other` (no id) for a link from any other site, null without a link. The unique pair keeps a
            // judge problem from entering the catalog twice; `other` rows never collide (null id).
            $table->enum('platform', ['leetcode', 'codeforces', 'atcoder', 'cses', 'other'])->nullable()->after('url');
            $table->string('external_id', 100)->nullable()->after('platform');

            $table->unique(['platform', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropUnique(['platform', 'external_id']);
            $table->dropColumn(['platform', 'external_id']);
        });
    }
};
