<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The seed problem catalog, one seeder per judge: six to fifteen free problems per pattern, from easy to hard,
 * checked against each judge's own problem list. It grows with use through the problem candidates. Codeforces
 * and AtCoder map their rating to a difficulty; LeetCode gives its own and CSES is set by hand.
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
