<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The seed problem catalog, one seeder per judge: a few classic problems per pattern, checked against each
 * judge's own problem list. It grows with use through the problem candidates; `docs/pattern-catalog.md`
 * explains the selection and how each judge's level maps to a difficulty.
 */
class ProblemSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LeetCodeProblemSeeder::class,
            CodeforcesProblemSeeder::class,
            CsesProblemSeeder::class,
            AtCoderProblemSeeder::class,
        ]);
    }
}
