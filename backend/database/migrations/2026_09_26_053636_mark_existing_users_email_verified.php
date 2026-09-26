<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Email verification is enforced from now on; accounts that predate it keep signing in.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Irreversible on purpose: it cannot tell backfilled accounts from genuinely verified ones.
    }
};
