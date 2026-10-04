<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Model events stay on: the catalog models derive their slug and a
     * problem its judge identity on save.
     */
    public function run(): void
    {
        $this->call([
            PatternSeeder::class,
            PatternPrerequisiteSeeder::class,
            ProblemSeeder::class,
        ]);

        // Demo accounts with a known password exist only for local manual testing, never elsewhere.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        // Known accounts for manual API testing (Postman). Password: "password".
        User::updateOrCreate(
            ['email' => 'admin@corex.test'],
            [
                'name' => 'Admin Demo',
                'username' => 'admindemo',
                'role' => 'admin',
                'is_active' => true,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'user@corex.test'],
            [
                'name' => 'Azael Demo',
                'username' => 'azaeldemo',
                'role' => 'user',
                'is_active' => true,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        // Reports on problems outside the catalog, so Admin › Candidatos has something to review.
        $this->call(ProblemCandidateSeeder::class);
    }
}
