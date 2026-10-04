<?php

namespace Database\Seeders;

use App\Models\Pattern;
use Illuminate\Database\Seeder;
use LogicException;

/**
 * The informational prerequisite edges shown on the roadmap and the pattern page. They lock nothing. Edges
 * the admin added are kept.
 */
class PatternPrerequisiteSeeder extends Seeder
{
    /**
     * The prerequisites of each pattern, keyed by pattern slug.
     *
     * @var array<string, list<string>>
     */
    private array $prerequisites = [
        'two-pointers' => ['sorting'],
        'sliding-window' => ['two-pointers'],
        'merge-intervals' => ['sorting'],
        'greedy' => ['sorting'],
        'fast-slow-pointers' => ['linked-list-manipulation'],
        'binary-search-on-answer' => ['binary-search'],
        'sweep-line-difference-array' => ['prefix-sum', 'sorting'],
        'knapsack-dp' => ['dynamic-programming'],
        '2d-dp' => ['dynamic-programming'],
        'topological-sort' => ['bfs-dfs'],
        'two-heaps' => ['top-k-heap'],
        'k-way-merge' => ['top-k-heap'],
        'monotonic-queue' => ['sliding-window', 'stack-monotonic-stack'],
        'shortest-paths' => ['bfs-dfs', 'top-k-heap'],
        'minimum-spanning-tree' => ['union-find', 'sorting'],
        'tree-dp' => ['dynamic-programming', 'bfs-dfs'],
        'bitmask-dp' => ['dynamic-programming', 'bit-manipulation'],
        'interval-dp' => ['2d-dp'],
        'fenwick-tree' => ['prefix-sum'],
        'segment-tree' => ['prefix-sum'],
        'combinatorics' => ['modular-arithmetic'],
        'string-hashing' => ['modular-arithmetic', 'hashmap-hashset'],
        'lazy-segment-tree' => ['segment-tree'],
        'binary-lifting-lca' => ['bfs-dfs', 'bit-manipulation'],
        'digit-dp' => ['dynamic-programming'],
        'game-theory' => ['dynamic-programming', 'bit-manipulation'],
        'meet-in-the-middle' => ['backtracking', 'binary-search'],
        'max-flow-matching' => ['bfs-dfs'],
        'scc-2-sat' => ['topological-sort'],
        'computational-geometry' => ['sorting'],
        'matrix-exponentiation' => ['modular-arithmetic', 'dynamic-programming'],
        'sqrt-decomposition-mos' => ['prefix-sum', 'sorting'],
        'probability-expected-value' => ['dynamic-programming', 'modular-arithmetic'],
    ];

    public function run(): void
    {
        $patterns = Pattern::query()->get()->keyBy('slug');
        $find = fn (string $slug): Pattern => $patterns->get($slug)
            ?? throw new LogicException("Unknown pattern [{$slug}].");

        foreach ($this->prerequisites as $patternSlug => $prerequisiteSlugs) {
            $find($patternSlug)->prerequisites()->syncWithoutDetaching(
                array_map(fn (string $slug): int => $find($slug)->id, $prerequisiteSlugs),
            );
        }
    }
}
