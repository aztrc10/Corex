<?php

namespace Database\Seeders;

use App\Services\Catalog\ProblemPlatform;

class CodeforcesProblemSeeder extends CatalogProblemSeeder
{
    protected function platform(): ProblemPlatform
    {
        return ProblemPlatform::Codeforces;
    }

    /**
     * Codeforces problems, keyed by contest and index. Each keeps its rating, mapped to a difficulty.
     *
     * @return array<string, list<array{id: string, title: string, rating: int}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => '4C', 'title' => 'Registration System', 'rating' => 1300],
            ],
            'two-pointers' => [
                ['id' => '279B', 'title' => 'Books', 'rating' => 1400],
            ],
            'sliding-window' => [
                ['id' => '660C', 'title' => 'Hard Process', 'rating' => 1600],
            ],
            'bfs-dfs' => [
                ['id' => '580C', 'title' => 'Kefa and Park', 'rating' => 1500],
            ],
            'binary-search' => [
                ['id' => '706B', 'title' => 'Interesting drink', 'rating' => 1100],
            ],
            'dynamic-programming' => [
                ['id' => '455A', 'title' => 'Boredom', 'rating' => 1500],
            ],
            'sorting' => [
                ['id' => '1360B', 'title' => 'Honest Coach', 'rating' => 800],
                ['id' => '405A', 'title' => 'Gravity Flip', 'rating' => 900],
            ],
            'stack-monotonic-stack' => [
                ['id' => '5C', 'title' => 'Longest Regular Bracket Sequence', 'rating' => 1900],
            ],
            'prefix-sum' => [
                ['id' => '466C', 'title' => 'Number of Ways', 'rating' => 1700],
            ],
            'greedy' => [
                ['id' => '545D', 'title' => 'Queue', 'rating' => 1300],
            ],
            'binary-search-on-answer' => [
                ['id' => '1201C', 'title' => 'Maximum Median', 'rating' => 1400],
            ],
            'sweep-line-difference-array' => [
                ['id' => '816B', 'title' => 'Karen and Coffee', 'rating' => 1400],
                ['id' => '276C', 'title' => 'Little Girl and Maximum Sum', 'rating' => 1500],
            ],
            'divisibility-primes' => [
                ['id' => '26A', 'title' => 'Almost Prime', 'rating' => 900],
            ],
            'invariants-parity' => [
                ['id' => '1669C', 'title' => 'Odd/Even Increments', 'rating' => 800],
                ['id' => '1201B', 'title' => 'Zero Array', 'rating' => 1500],
            ],
            'topological-sort' => [
                ['id' => '510C', 'title' => 'Fox And Names', 'rating' => 1600],
            ],
            'union-find' => [
                ['id' => '1167C', 'title' => 'News Distribution', 'rating' => 1400],
            ],
            'trie' => [
                ['id' => '706D', 'title' => 'Vasiliy\'s Multiset', 'rating' => 1800],
            ],
            'bit-manipulation' => [
                ['id' => '1097B', 'title' => 'Petr and a Combination Lock', 'rating' => 1200],
            ],
            'shortest-paths' => [
                ['id' => '20C', 'title' => 'Dijkstra?', 'rating' => 1900],
            ],
            'minimum-spanning-tree' => [
                ['id' => '1095F', 'title' => 'Make It Connected', 'rating' => 1900],
            ],
            'tree-dp' => [
                ['id' => '1092F', 'title' => 'Tree with Maximum Cost', 'rating' => 1900],
            ],
            'bitmask-dp' => [
                ['id' => '580D', 'title' => 'Kefa and Dishes', 'rating' => 1800],
            ],
            'interval-dp' => [
                ['id' => '1132F', 'title' => 'Clear the String', 'rating' => 2000],
            ],
            'fenwick-tree' => [
                ['id' => '61E', 'title' => 'Enemy is weak', 'rating' => 1900],
            ],
            'segment-tree' => [
                ['id' => '339D', 'title' => 'Xenia and Bit Operations', 'rating' => 1700],
            ],
            'combinatorics' => [
                ['id' => '300C', 'title' => 'Beautiful Numbers', 'rating' => 1800],
            ],
            'string-hashing' => [
                ['id' => '271D', 'title' => 'Good Substrings', 'rating' => 1800],
            ],
            'kmp-z-function' => [
                ['id' => '126B', 'title' => 'Password', 'rating' => 1700],
            ],
            'lazy-segment-tree' => [
                ['id' => '52C', 'title' => 'Circular RMQ', 'rating' => 2200],
            ],
            'binary-lifting-lca' => [
                ['id' => '1328E', 'title' => 'Tree Queries', 'rating' => 1900],
            ],
            'meet-in-the-middle' => [
                ['id' => '888E', 'title' => 'Maximum Subsequence', 'rating' => 1800],
            ],
            'max-flow-matching' => [
                ['id' => '498C', 'title' => 'Array and Operations', 'rating' => 2100],
            ],
            'scc-2-sat' => [
                ['id' => '427C', 'title' => 'Checkposts', 'rating' => 1700],
            ],
            'computational-geometry' => [
                ['id' => '166B', 'title' => 'Polygons', 'rating' => 2100],
            ],
            'matrix-exponentiation' => [
                ['id' => '1117D', 'title' => 'Magic Gems', 'rating' => 2100],
            ],
            'sqrt-decomposition-mos' => [
                ['id' => '86D', 'title' => 'Powerful array', 'rating' => 2200],
                ['id' => '13E', 'title' => 'Holes', 'rating' => 2700],
            ],
            'probability-expected-value' => [
                ['id' => '148D', 'title' => 'Bag of mice', 'rating' => 1800],
            ],
        ];
    }

    /**
     * A rating up to 1200 is easy, up to 1700 medium, and anything above hard.
     *
     * @param  array{id: string, title: string, rating: int}  $problem
     */
    protected function difficulty(array $problem): string
    {
        return match (true) {
            $problem['rating'] <= 1200 => 'easy',
            $problem['rating'] <= 1700 => 'medium',
            default => 'hard',
        };
    }
}
