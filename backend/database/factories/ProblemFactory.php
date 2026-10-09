<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Problem>
 */
class ProblemFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 100000),
            'url' => fake()->optional()->url(),
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
        ];
    }

    public function difficulty(string $difficulty): static
    {
        return $this->state(fn (array $attributes) => [
            'difficulty' => $difficulty,
        ]);
    }

    /**
     * A problem of a recognized judge: the model derives its identity from the rebuilt link.
     */
    public function fromJudge(ProblemPlatform $platform, string $externalId): static
    {
        return $this->state(fn (array $attributes) => [
            'url' => (new ProblemIdentity($platform, $externalId))->url(),
        ]);
    }

    /**
     * The judge's own rating (Codeforces, or the AtCoder Problems estimate).
     */
    public function rated(int $rating): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => $rating,
        ]);
    }
}
