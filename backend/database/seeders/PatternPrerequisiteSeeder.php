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
        'sliding-window' => ['two-pointers'],
        'monotonic-stack' => ['stack'],
        'binary-tree-bfs' => ['binary-tree-dfs'],
        'binary-search-tree' => ['binary-tree-dfs'],
        'fast-slow-pointers' => ['linked-list-manipulation'],
        'merge-intervals' => ['sorting'],
        'greedy' => ['sorting'],
        'binary-search-on-answer' => ['binary-search'],
        'difference-array' => ['prefix-sum'],
        'graph-bfs' => ['graph-dfs'],
        'two-heaps' => ['heap-priority-queue'],
        'k-way-merge' => ['heap-priority-queue'],
        'monotonic-queue' => ['sliding-window', 'monotonic-stack'],
        'trie' => ['hashmap-hashset'],
        'union-find' => ['graph-dfs'],
        'topological-sort' => ['graph-dfs'],
        'implicit-graphs' => ['graph-bfs'],
        'bipartite-graphs' => ['graph-dfs'],
        'dijkstra' => ['graph-bfs', 'heap-priority-queue'],
        'minimum-spanning-tree' => ['union-find', 'sorting'],
        'sweep-line' => ['sorting'],
        'knapsack-dp' => ['1-d-dp'],
        'grid-dp' => ['1-d-dp'],
        'two-sequence-dp' => ['1-d-dp'],
        'state-machine-dp' => ['1-d-dp'],
        'longest-increasing-subsequence' => ['1-d-dp', 'binary-search'],
        'tree-dp' => ['1-d-dp', 'graph-dfs'],
        'ordered-set-multiset' => ['binary-search'],
        'functional-graphs' => ['graph-dfs'],
        'bellman-ford' => ['dijkstra'],
        'floyd-warshall' => ['dijkstra'],
        'interval-dp' => ['two-sequence-dp'],
        'bitmask-dp' => ['1-d-dp', 'bit-manipulation'],
        'bridges-articulation-points' => ['graph-dfs'],
        'rerooting-dp' => ['tree-dp'],
        'fenwick-tree' => ['prefix-sum'],
        'segment-tree' => ['prefix-sum'],
        'sparse-table' => ['bit-manipulation'],
        'combinatorics' => ['modular-arithmetic'],
        'string-hashing' => ['modular-arithmetic', 'hashmap-hashset'],
        'strongly-connected-components' => ['topological-sort'],
        'binary-lifting-lca' => ['graph-dfs', 'bit-manipulation'],
        'euler-tour' => ['graph-dfs', 'fenwick-tree'],
        'digit-dp' => ['1-d-dp'],
        'game-theory' => ['1-d-dp', 'bit-manipulation'],
        'meet-in-the-middle' => ['backtracking', 'binary-search'],
        'probability-expected-value' => ['1-d-dp', 'modular-arithmetic'],
        'lazy-segment-tree' => ['segment-tree'],
        '2-sat' => ['strongly-connected-components'],
        'max-flow-matching' => ['graph-bfs'],
        'min-cost-flow' => ['max-flow-matching', 'bellman-ford'],
        'matrix-exponentiation' => ['modular-arithmetic', '1-d-dp'],
        'sqrt-decomposition' => ['prefix-sum'],
        'mos-algorithm' => ['sqrt-decomposition'],
        'computational-geometry' => ['sorting'],
        'eulerian-path' => ['graph-dfs'],
        'heavy-light-decomposition' => ['segment-tree', 'binary-lifting-lca'],
        'centroid-decomposition' => ['tree-dp'],
        'small-to-large-merging' => ['tree-dp'],
        'convex-hull-trick' => ['1-d-dp', 'binary-search'],
        'sos-dp' => ['bitmask-dp'],
        'fft-ntt' => ['modular-arithmetic'],
        'suffix-array-automaton' => ['kmp-z-function'],
        'aho-corasick' => ['trie', 'kmp-z-function'],
        'manacher' => ['kmp-z-function'],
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
