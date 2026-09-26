<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PatternSeeder::class,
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
    }
}
