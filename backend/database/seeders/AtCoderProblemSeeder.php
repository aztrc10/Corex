<?php

namespace Database\Seeders;

use App\Services\Catalog\ProblemPlatform;

class AtCoderProblemSeeder extends CatalogProblemSeeder
{
    protected function platform(): ProblemPlatform
    {
        return ProblemPlatform::AtCoder;
    }

    /**
     * AtCoder tasks, keyed by contest and task: the Educational DP Contest, the Library Practice Contest and classic ABC/AGC problems.
     *
     * @return array<string, list<array{id: string, title: string, difficulty: string}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => 'abc137/abc137_c', 'title' => 'Green Bin', 'difficulty' => 'easy'],
            ],
            'two-pointers' => [
                ['id' => 'abc302/abc302_d', 'title' => 'Impartial Gift', 'difficulty' => 'easy'],
            ],
            'sliding-window' => [
                ['id' => 'abc130/abc130_d', 'title' => 'Enough Array', 'difficulty' => 'medium'],
            ],
            'bfs-dfs' => [
                ['id' => 'abc151/abc151_d', 'title' => 'Maze Master', 'difficulty' => 'medium'],
            ],
            'binary-search' => [
                ['id' => 'abc143/abc143_d', 'title' => 'Triangles', 'difficulty' => 'easy'],
            ],
            'dynamic-programming' => [
                ['id' => 'dp/dp_a', 'title' => 'Frog 1', 'difficulty' => 'easy'],
            ],
            'backtracking' => [
                ['id' => 'abc165/abc165_c', 'title' => 'Many Requirements', 'difficulty' => 'medium'],
            ],
            'merge-intervals' => [
                ['id' => 'abc256/abc256_d', 'title' => 'Union of Interval', 'difficulty' => 'easy'],
            ],
            'top-k-heap' => [
                ['id' => 'abc141/abc141_d', 'title' => 'Powerful Discount Tickets', 'difficulty' => 'medium'],
            ],
            'binary-search-on-answer' => [
                ['id' => 'abc174/abc174_e', 'title' => 'Logs', 'difficulty' => 'medium'],
            ],
            'sweep-line-difference-array' => [
                ['id' => 'abc188/abc188_d', 'title' => 'Snuke Prime', 'difficulty' => 'medium'],
            ],
            'knapsack-dp' => [
                ['id' => 'dp/dp_d', 'title' => 'Knapsack 1', 'difficulty' => 'medium'],
                ['id' => 'dp/dp_e', 'title' => 'Knapsack 2', 'difficulty' => 'medium'],
            ],
            '2d-dp' => [
                ['id' => 'dp/dp_f', 'title' => 'LCS', 'difficulty' => 'medium'],
                ['id' => 'dp/dp_h', 'title' => 'Grid 1', 'difficulty' => 'medium'],
            ],
            'divisibility-primes' => [
                ['id' => 'abc170/abc170_d', 'title' => 'Not Divisible', 'difficulty' => 'medium'],
            ],
            'invariants-parity' => [
                ['id' => 'agc010/agc010_a', 'title' => 'Addition', 'difficulty' => 'easy'],
            ],
            'topological-sort' => [
                ['id' => 'abc223/abc223_d', 'title' => 'Restricted Permutation', 'difficulty' => 'medium'],
            ],
            'union-find' => [
                ['id' => 'abc120/abc120_d', 'title' => 'Decayed Bridges', 'difficulty' => 'medium'],
            ],
            'trie' => [
                ['id' => 'abc353/abc353_e', 'title' => 'Yet Another Sigma Problem', 'difficulty' => 'medium'],
            ],
            'bit-manipulation' => [
                ['id' => 'abc147/abc147_d', 'title' => 'Xor Sum 4', 'difficulty' => 'medium'],
            ],
            'two-heaps' => [
                ['id' => 'abc127/abc127_f', 'title' => 'Absolute Minima', 'difficulty' => 'hard'],
            ],
            'shortest-paths' => [
                ['id' => 'abc213/abc213_e', 'title' => 'Stronger Takahashi', 'difficulty' => 'hard'],
            ],
            'minimum-spanning-tree' => [
                ['id' => 'abc218/abc218_e', 'title' => 'Destruction', 'difficulty' => 'medium'],
            ],
            'tree-dp' => [
                ['id' => 'dp/dp_p', 'title' => 'Independent Set', 'difficulty' => 'medium'],
            ],
            'bitmask-dp' => [
                ['id' => 'dp/dp_o', 'title' => 'Matching', 'difficulty' => 'hard'],
            ],
            'interval-dp' => [
                ['id' => 'dp/dp_l', 'title' => 'Deque', 'difficulty' => 'medium'],
                ['id' => 'dp/dp_n', 'title' => 'Slimes', 'difficulty' => 'hard'],
            ],
            'fenwick-tree' => [
                ['id' => 'practice2/practice2_b', 'title' => 'Fenwick Tree', 'difficulty' => 'medium'],
            ],
            'segment-tree' => [
                ['id' => 'practice2/practice2_j', 'title' => 'Segment Tree', 'difficulty' => 'medium'],
            ],
            'combinatorics' => [
                ['id' => 'abc145/abc145_d', 'title' => 'Knight', 'difficulty' => 'medium'],
            ],
            'string-hashing' => [
                ['id' => 'abc284/abc284_f', 'title' => 'ABCBAC', 'difficulty' => 'hard'],
            ],
            'lazy-segment-tree' => [
                ['id' => 'practice2/practice2_k', 'title' => 'Range Affine Range Sum', 'difficulty' => 'hard'],
            ],
            'binary-lifting-lca' => [
                ['id' => 'abc167/abc167_d', 'title' => 'Teleporter', 'difficulty' => 'easy'],
            ],
            'digit-dp' => [
                ['id' => 'dp/dp_s', 'title' => 'Digit Sum', 'difficulty' => 'hard'],
                ['id' => 'abc154/abc154_e', 'title' => 'Almost Everywhere Zero', 'difficulty' => 'medium'],
            ],
            'game-theory' => [
                ['id' => 'dp/dp_k', 'title' => 'Stones', 'difficulty' => 'medium'],
            ],
            'meet-in-the-middle' => [
                ['id' => 'abc184/abc184_f', 'title' => 'Programming Contest', 'difficulty' => 'hard'],
            ],
            'max-flow-matching' => [
                ['id' => 'practice2/practice2_d', 'title' => 'Maxflow', 'difficulty' => 'hard'],
            ],
            'scc-2-sat' => [
                ['id' => 'practice2/practice2_h', 'title' => 'Two SAT', 'difficulty' => 'hard'],
            ],
            'computational-geometry' => [
                ['id' => 'abc266/abc266_c', 'title' => 'Convex Quadrilateral', 'difficulty' => 'easy'],
            ],
            'matrix-exponentiation' => [
                ['id' => 'dp/dp_r', 'title' => 'Walk', 'difficulty' => 'hard'],
            ],
            'sqrt-decomposition-mos' => [
                ['id' => 'abc242/abc242_g', 'title' => 'Range Pairing Query', 'difficulty' => 'hard'],
            ],
            'probability-expected-value' => [
                ['id' => 'dp/dp_i', 'title' => 'Coins', 'difficulty' => 'hard'],
                ['id' => 'dp/dp_j', 'title' => 'Sushi', 'difficulty' => 'hard'],
            ],
        ];
    }
}
