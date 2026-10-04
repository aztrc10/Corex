<?php

namespace Database\Seeders;

use App\Models\Pattern;
use App\Models\Problem;
use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;
use Illuminate\Database\Seeder;
use LogicException;

/**
 * The catalog problems of one judge. Each problem is upserted by its judge identity, so a rerun updates it
 * in place, and its link is always rebuilt from that identity. A problem listed under several patterns is
 * linked to all of them.
 */
abstract class CatalogProblemSeeder extends Seeder
{
    abstract protected function platform(): ProblemPlatform;

    /**
     * The problems of each pattern, keyed by pattern slug. `id` is the judge's external id.
     *
     * @return array<string, list<array{id: string, title: string, difficulty?: string, rating?: int}>>
     */
    abstract protected function catalog(): array;

    /**
     * @param  array{id: string, title: string, difficulty?: string, rating?: int}  $problem
     */
    protected function difficulty(array $problem): string
    {
        return $problem['difficulty'];
    }

    public function run(): void
    {
        $patternIds = Pattern::query()->pluck('id', 'slug');

        foreach ($this->catalog() as $patternSlug => $problems) {
            $patternId = $patternIds->get($patternSlug)
                ?? throw new LogicException("Unknown pattern [{$patternSlug}].");

            foreach ($problems as $data) {
                $identity = new ProblemIdentity($this->platform(), $data['id']);

                $problem = Problem::query()->updateOrCreate(
                    $identity->attributes(),
                    [
                        'title' => $data['title'],
                        'url' => $identity->url(),
                        'difficulty' => $this->difficulty($data),
                    ],
                );

                $problem->patterns()->syncWithoutDetaching([$patternId]);
            }
        }
    }
}
