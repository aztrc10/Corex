<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    /**
     * A user who answered the practice profile.
     *
     * @param  list<string>  $platforms
     * @param  array<string, int>  $ratings
     * @param  list<int>  $knownPatternIds
     */
    public function practising(string $goal, string $level, array $platforms, array $ratings = [], array $knownPatternIds = []): static
    {
        return $this->state(fn (array $attributes) => [
            'practice' => [
                'goal' => $goal,
                'level' => $level,
                'platforms' => $platforms,
                'ratings' => $ratings,
                'known_pattern_ids' => $knownPatternIds,
            ],
        ]);
    }
}
