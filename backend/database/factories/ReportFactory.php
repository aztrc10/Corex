<?php

namespace Database\Factories;

use App\Models\ExternalProblem;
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

    /**
     * A report on a judge problem outside the catalog.
     */
    public function external(?ExternalProblem $externalProblem = null, ?string $title = null): static
    {
        return $this->state(fn (array $attributes) => [
            'problem_id' => null,
            'external_problem_id' => $externalProblem ?? ExternalProblem::factory(),
            'problem_title' => $title,
        ]);
    }

    /**
     * The judge's rating the reporter gave the outside problem.
     */
    public function withProblemRating(int $rating): static
    {
        return $this->state(fn (array $attributes) => [
            'problem_rating' => $rating,
        ]);
    }

    /**
     * A report that names its problem only by a title the user typed.
     */
    public function custom(string $title = 'Ejercicio del curso'): static
    {
        return $this->state(fn (array $attributes) => [
            'problem_id' => null,
            'problem_title' => $title,
        ]);
    }

    public function result(string $result): static
    {
        return $this->state(fn (array $attributes) => [
            'result' => $result,
        ]);
    }
}
