<?php

namespace Database\Factories;

use App\Models\Pattern;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pattern>
 */
class PatternFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 100000),
            'tier' => fake()->numberBetween(1, 5),
            'track' => 'both',
            'description' => fake()->optional()->sentence(),
            'sort_order' => 0,
        ];
    }

    public function tier(int $tier): static
    {
        return $this->state(fn (array $attributes) => [
            'tier' => $tier,
        ]);
    }

    public function interviewOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'track' => 'interview',
        ]);
    }

    public function competitiveOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'track' => 'competitive',
        ]);
    }
}
