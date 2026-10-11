<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The `both` goal is gone; a profile that chose it moves to `general`. Decoded in PHP so the same
        // migration runs on PostgreSQL and SQLite, whose JSON functions differ.
        DB::table('users')->whereNotNull('practice')->orderBy('id')->each(function (object $user): void {
            $practice = json_decode($user->practice, true);

            if (($practice['goal'] ?? null) !== 'both') {
                return;
            }

            $practice['goal'] = 'general';
            DB::table('users')->where('id', $user->id)->update(['practice' => json_encode($practice)]);
        });
    }

    public function down(): void
    {
        // Irreversible on purpose: a `general` profile does not record whether it was `both` before.
    }
};
