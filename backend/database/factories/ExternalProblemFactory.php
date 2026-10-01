<?php

namespace Database\Factories;

use App\Models\ExternalProblem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalProblem>
 */
class ExternalProblemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'platform' => 'codeforces',
            'external_id' => fake()->unique()->numberBetween(1, 2200).fake()->randomElement(['A', 'B', 'C', 'D']),
            'status' => ExternalProblem::PENDING,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'reviewed_at' => $status === ExternalProblem::PENDING ? null : now(),
        ]);
    }
}
