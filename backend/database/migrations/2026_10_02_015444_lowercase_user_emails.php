<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Emails are lowercased on input from now on, so stored ones must match. Two accounts that only
        // differ in casing make the unique index refuse the update instead of merging them.
        DB::table('users')->update(['email' => DB::raw('lower(email)')]);
    }

    public function down(): void
    {
        // Irreversible on purpose: the original casing is not kept anywhere.
    }
};
