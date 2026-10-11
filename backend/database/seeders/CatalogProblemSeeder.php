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
 * in place, and its link is always rebuilt from that identity. A problem is listed once, under the pattern it
 * trains most directly, and `also` links it to every other pattern whose standard solution solves it: a catalog
 * problem can only be reported under the patterns it is linked to.
 */
abstract class CatalogProblemSeeder extends Seeder
{
    abstract protected function platform(): ProblemPlatform;

    /**
     * The problems of each pattern, keyed by pattern slug. `id` is the judge's external id and `rating` the
     * judge's own rating, when it has one.
     *
     * @return array<string, list<array{id: string, title: string, difficulty?: string, rating?: int, also?: list<string>}>>
     */
    abstract protected function catalog(): array;

    /**
     * @param  array{id: string, title: string, difficulty?: string, rating?: int, also?: list<string>}  $problem
     */
    protected function difficulty(array $problem): string
    {
        return $problem['difficulty'];
    }

    public function run(): void
    {
        $patternIds = Pattern::query()->pluck('id', 'slug');

        foreach ($this->catalog() as $patternSlug => $problems) {
            foreach ($problems as $data) {
                $linked = array_map(
                    fn (string $slug): int => $patternIds->get($slug) ?? throw new LogicException("Unknown pattern [{$slug}]."),
                    [$patternSlug, ...($data['also'] ?? [])],
                );
                $identity = new ProblemIdentity($this->platform(), $data['id']);

                $problem = Problem::query()->updateOrCreate(
                    $identity->attributes(),
                    [
                        'title' => $data['title'],
                        'url' => $identity->url(),
                        'difficulty' => $this->difficulty($data),
                        'rating' => $data['rating'] ?? null,
                    ],
                );

                $problem->patterns()->syncWithoutDetaching($linked);
            }
        }
    }
}
