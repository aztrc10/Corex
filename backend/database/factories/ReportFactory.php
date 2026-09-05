<?php

namespace Database\Factories;

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'problem_id' => Problem::factory(),
            'pattern_id' => Pattern::factory(),
            'result' => fake()->randomElement(['failed', 'hinted', 'solved', 'easy_solved']),
            'review_duration' => fake()->optional()->numberBetween(2000, 900000),
        ];
    }

    public function result(string $result): static
    {
        return $this->state(fn (array $attributes) => [
            'result' => $result,
        ]);
    }
}
