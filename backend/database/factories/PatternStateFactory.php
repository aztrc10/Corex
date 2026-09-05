<?php

namespace Database\Factories;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatternState>
 */
class PatternStateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pattern_id' => Pattern::factory(),
            'stability' => null,
            'difficulty' => null,
            'state' => 'learning',
            'step' => 0,
            'last_review' => null,
            'next_review_due' => now(),
            'retrievability' => null,
        ];
    }

    /**
     * A pattern the user has already reviewed at least once.
     */
    public function reviewed(): static
    {
        return $this->state(fn (array $attributes) => [
            'stability' => fake()->randomFloat(4, 1, 100),
            'difficulty' => fake()->randomFloat(4, 1, 10),
            'state' => 'review',
            'step' => null,
            'last_review' => now()->subDays(fake()->numberBetween(1, 10)),
            'next_review_due' => now()->addDays(fake()->numberBetween(1, 30)),
            'retrievability' => fake()->randomFloat(4, 0, 1),
        ]);
    }
}
