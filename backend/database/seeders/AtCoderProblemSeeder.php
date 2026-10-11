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
     * AtCoder tasks, keyed by contest and task: the Educational DP Contest, the Library Practice Contest and classic
     * ABC/ARC/AGC problems. A task keeps its AtCoder Problems estimate as its rating; the two contests have no estimate,
     * so their tasks carry a difficulty set from their place in the contest.
     *
     * @return array<string, list<array{id: string, title: string, rating?: int, difficulty?: string, also?: list<string>}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => 'abc137/abc137_c', 'title' => 'Green Bin', 'rating' => 597],
            ],
            'two-pointers' => [
                ['id' => 'abc302/abc302_d', 'title' => 'Impartial Gift', 'rating' => 682, 'also' => ['binary-search']],
            ],
            'sliding-window' => [
                ['id' => 'abc130/abc130_d', 'title' => 'Enough Array', 'rating' => 865],
            ],
            'sorting' => [
                ['id' => 'abc088/abc088_b', 'title' => 'Card Game for Two', 'rating' => 93],
            ],
            'binary-search' => [
                ['id' => 'abc143/abc143_d', 'title' => 'Triangles', 'rating' => 686],
            ],
            'stack' => [
                ['id' => 'abc307/abc307_d', 'title' => 'Mismatched Parentheses', 'rating' => 666],
            ],
            'monotonic-stack' => [
                ['id' => 'abc189/abc189_c', 'title' => 'Mandarin Orange', 'rating' => 565],
            ],
            'heap-priority-queue' => [
                ['id' => 'abc141/abc141_d', 'title' => 'Powerful Discount Tickets', 'rating' => 823],
                ['id' => 'abc137/abc137_d', 'title' => 'Summer Vacation', 'rating' => 1313, 'also' => ['greedy']],
            ],
            'merge-intervals' => [
                ['id' => 'abc256/abc256_d', 'title' => 'Union of Interval', 'rating' => 546],
            ],
            'greedy' => [
                ['id' => 'abc131/abc131_d', 'title' => 'Megalomania', 'rating' => 588, 'also' => ['sorting']],
            ],
            'binary-search-on-answer' => [
                ['id' => 'abc174/abc174_e', 'title' => 'Logs', 'rating' => 1227],
            ],
            'difference-array' => [
                ['id' => 'abc183/abc183_d', 'title' => 'Water Heater', 'rating' => 662],
            ],
            'graph-dfs' => [
                ['id' => 'abc284/abc284_c', 'title' => 'Count Connected Components', 'rating' => 193, 'also' => ['union-find']],
            ],
            'graph-bfs' => [
                ['id' => 'abc151/abc151_d', 'title' => 'Maze Master', 'rating' => 959],
            ],
            'backtracking' => [
                ['id' => 'abc165/abc165_c', 'title' => 'Many Requirements', 'rating' => 1136],
            ],
            '1-d-dp' => [
                ['id' => 'dp/dp_a', 'title' => 'Frog 1', 'difficulty' => 'easy'],
            ],
            'bit-manipulation' => [
                ['id' => 'abc147/abc147_d', 'title' => 'Xor Sum 4', 'rating' => 1205],
            ],
            'divisibility-primes' => [
                ['id' => 'abc170/abc170_d', 'title' => 'Not Divisible', 'rating' => 1033],
                ['id' => 'abc084/abc084_d', 'title' => '2017-like Number', 'rating' => 980, 'also' => ['prefix-sum']],
            ],
            'modular-arithmetic' => [
                ['id' => 'abc178/abc178_c', 'title' => 'Ubiquity', 'rating' => 653],
            ],
            'invariants-parity' => [
                ['id' => 'agc010/agc010_a', 'title' => 'Addition', 'rating' => 0],
            ],
            'two-heaps' => [
                ['id' => 'abc127/abc127_f', 'title' => 'Absolute Minima', 'rating' => 2003],
            ],
            'trie' => [
                ['id' => 'abc353/abc353_e', 'title' => 'Yet Another Sigma Problem', 'rating' => 1217],
            ],
            'union-find' => [
                ['id' => 'practice2/practice2_a', 'title' => 'Disjoint Set Union', 'difficulty' => 'easy'],
                ['id' => 'abc120/abc120_d', 'title' => 'Decayed Bridges', 'rating' => 1355],
            ],
            'topological-sort' => [
                ['id' => 'dp/dp_g', 'title' => 'Longest Path', 'difficulty' => 'medium'],
                ['id' => 'abc223/abc223_d', 'title' => 'Restricted Permutation', 'rating' => 1069, 'also' => ['heap-priority-queue']],
            ],
            'bipartite-graphs' => [
                ['id' => 'abc282/abc282_d', 'title' => 'Make Bipartite 2', 'rating' => 1154],
            ],
            'dijkstra' => [
                ['id' => 'abc213/abc213_e', 'title' => 'Stronger Takahashi', 'rating' => 1423],
            ],
            'minimum-spanning-tree' => [
                ['id' => 'abc218/abc218_e', 'title' => 'Destruction', 'rating' => 1004],
                ['id' => 'abc282/abc282_e', 'title' => 'Choose Two and Eat One', 'rating' => 1604],
            ],
            'sweep-line' => [
                ['id' => 'abc188/abc188_d', 'title' => 'Snuke Prime', 'rating' => 933, 'also' => ['difference-array']],
            ],
            'knapsack-dp' => [
                ['id' => 'dp/dp_d', 'title' => 'Knapsack 1', 'difficulty' => 'medium'],
                ['id' => 'dp/dp_e', 'title' => 'Knapsack 2', 'difficulty' => 'medium'],
            ],
            'grid-dp' => [
                ['id' => 'dp/dp_h', 'title' => 'Grid 1', 'difficulty' => 'medium'],
            ],
            'two-sequence-dp' => [
                ['id' => 'dp/dp_f', 'title' => 'LCS', 'difficulty' => 'medium'],
            ],
            'state-machine-dp' => [
                ['id' => 'dp/dp_c', 'title' => 'Vacation', 'difficulty' => 'easy'],
            ],
            'longest-increasing-subsequence' => [
                ['id' => 'abc354/abc354_f', 'title' => 'Useless for LIS', 'rating' => 1639],
            ],
            'tree-dp' => [
                ['id' => 'dp/dp_p', 'title' => 'Independent Set', 'difficulty' => 'medium'],
            ],
            'ordered-set-multiset' => [
                ['id' => 'abc217/abc217_d', 'title' => 'Cutting Woods', 'rating' => 802],
            ],
            'functional-graphs' => [
                ['id' => 'abc167/abc167_d', 'title' => 'Teleporter', 'rating' => 754, 'also' => ['binary-lifting-lca']],
            ],
            'bellman-ford' => [
                ['id' => 'abc061/abc061_d', 'title' => 'Score Attack', 'rating' => 1838],
                ['id' => 'abc137/abc137_e', 'title' => 'Coins Respawn', 'rating' => 1740],
            ],
            'floyd-warshall' => [
                ['id' => 'abc208/abc208_d', 'title' => 'Shortest Path Queries 2', 'rating' => 1190],
            ],
            'interval-dp' => [
                ['id' => 'dp/dp_l', 'title' => 'Deque', 'difficulty' => 'medium', 'also' => ['game-theory']],
                ['id' => 'dp/dp_n', 'title' => 'Slimes', 'difficulty' => 'hard'],
            ],
            'bitmask-dp' => [
                ['id' => 'dp/dp_o', 'title' => 'Matching', 'difficulty' => 'hard'],
            ],
            'bridges-articulation-points' => [
                ['id' => 'abc075/abc075_c', 'title' => 'Bridge', 'rating' => 1067],
            ],
            'rerooting-dp' => [
                ['id' => 'abc220/abc220_f', 'title' => 'Distance Sums 2', 'rating' => 1304],
                ['id' => 'abc222/abc222_f', 'title' => 'Expensive Expense', 'rating' => 1934],
            ],
            'fenwick-tree' => [
                ['id' => 'practice2/practice2_b', 'title' => 'Fenwick Tree', 'difficulty' => 'medium'],
            ],
            'segment-tree' => [
                ['id' => 'practice2/practice2_j', 'title' => 'Segment Tree', 'difficulty' => 'medium'],
            ],
            'combinatorics' => [
                ['id' => 'abc145/abc145_d', 'title' => 'Knight', 'rating' => 1009],
                ['id' => 'abc156/abc156_d', 'title' => 'Bouquet', 'rating' => 1014, 'also' => ['modular-arithmetic']],
            ],
            'string-hashing' => [
                ['id' => 'abc284/abc284_f', 'title' => 'ABCBAC', 'rating' => 1575, 'also' => ['kmp-z-function']],
            ],
            'strongly-connected-components' => [
                ['id' => 'practice2/practice2_g', 'title' => 'SCC', 'difficulty' => 'medium'],
            ],
            'euler-tour' => [
                ['id' => 'abc294/abc294_g', 'title' => 'Distance Queries on a Tree', 'rating' => 1702, 'also' => ['binary-lifting-lca', 'heavy-light-decomposition']],
            ],
            'digit-dp' => [
                ['id' => 'abc154/abc154_e', 'title' => 'Almost Everywhere Zero', 'rating' => 1298],
                ['id' => 'dp/dp_s', 'title' => 'Digit Sum', 'difficulty' => 'hard'],
            ],
            'game-theory' => [
                ['id' => 'dp/dp_k', 'title' => 'Stones', 'difficulty' => 'medium'],
            ],
            'meet-in-the-middle' => [
                ['id' => 'abc184/abc184_f', 'title' => 'Programming Contest', 'rating' => 1423],
            ],
            'probability-expected-value' => [
                ['id' => 'dp/dp_i', 'title' => 'Coins', 'difficulty' => 'hard'],
                ['id' => 'dp/dp_j', 'title' => 'Sushi', 'difficulty' => 'hard'],
            ],
            'lazy-segment-tree' => [
                ['id' => 'practice2/practice2_k', 'title' => 'Range Affine Range Sum', 'difficulty' => 'hard'],
                ['id' => 'practice2/practice2_l', 'title' => 'Lazy Segment Tree', 'difficulty' => 'hard'],
            ],
            '2-sat' => [
                ['id' => 'practice2/practice2_h', 'title' => 'Two SAT', 'difficulty' => 'hard'],
            ],
            'max-flow-matching' => [
                ['id' => 'practice2/practice2_d', 'title' => 'Maxflow', 'difficulty' => 'hard'],
            ],
            'min-cost-flow' => [
                ['id' => 'practice2/practice2_e', 'title' => 'MinCostFlow', 'difficulty' => 'hard'],
            ],
            'matrix-exponentiation' => [
                ['id' => 'dp/dp_r', 'title' => 'Walk', 'difficulty' => 'hard'],
            ],
            'mos-algorithm' => [
                ['id' => 'abc242/abc242_g', 'title' => 'Range Pairing Query', 'rating' => 1828],
            ],
            'computational-geometry' => [
                ['id' => 'abc266/abc266_c', 'title' => 'Convex Quadrilateral', 'rating' => 516],
            ],
            'convex-hull-trick' => [
                ['id' => 'dp/dp_z', 'title' => 'Frog 3', 'difficulty' => 'hard'],
            ],
            'sos-dp' => [
                ['id' => 'arc100/arc100_c', 'title' => 'Or Plus Max', 'rating' => 2111],
            ],
            'fft-ntt' => [
                ['id' => 'practice2/practice2_f', 'title' => 'Convolution', 'difficulty' => 'hard'],
            ],
            'suffix-array-automaton' => [
                ['id' => 'practice2/practice2_i', 'title' => 'Number of Substrings', 'difficulty' => 'hard'],
            ],
        ];
    }

    /**
     * An estimate under 800 is easy, under 1400 medium, and anything above hard.
     *
     * @param  array{id: string, title: string, rating?: int, difficulty?: string, also?: list<string>}  $problem
     */
    protected function difficulty(array $problem): string
    {
        return match (true) {
            ! isset($problem['rating']) => $problem['difficulty'],
            $problem['rating'] < 800 => 'easy',
            $problem['rating'] < 1400 => 'medium',
            default => 'hard',
        };
    }
}
