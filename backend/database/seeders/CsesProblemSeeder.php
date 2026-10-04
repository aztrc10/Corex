<?php

namespace Database\Seeders;

use App\Services\Catalog\ProblemPlatform;

class CsesProblemSeeder extends CatalogProblemSeeder
{
    protected function platform(): ProblemPlatform
    {
        return ProblemPlatform::Cses;
    }

    /**
     * CSES Problem Set tasks, keyed by task number. A title shared with a LeetCode problem carries a "(CSES)" suffix, because the slug comes from the title.
     *
     * @return array<string, list<array{id: string, title: string, difficulty: string}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => '1621', 'title' => 'Distinct Numbers', 'difficulty' => 'easy'],
            ],
            'two-pointers' => [
                ['id' => '1640', 'title' => 'Sum of Two Values', 'difficulty' => 'easy'],
            ],
            'sliding-window' => [
                ['id' => '2428', 'title' => 'Distinct Values Subarrays II', 'difficulty' => 'medium'],
            ],
            'bfs-dfs' => [
                ['id' => '1192', 'title' => 'Counting Rooms', 'difficulty' => 'easy'],
                ['id' => '1193', 'title' => 'Labyrinth', 'difficulty' => 'medium'],
            ],
            'dynamic-programming' => [
                ['id' => '1633', 'title' => 'Dice Combinations', 'difficulty' => 'medium'],
                ['id' => '1634', 'title' => 'Minimizing Coins', 'difficulty' => 'medium'],
            ],
            'backtracking' => [
                ['id' => '1622', 'title' => 'Creating Strings', 'difficulty' => 'easy'],
                ['id' => '1624', 'title' => 'Chessboard and Queens', 'difficulty' => 'easy'],
            ],
            'sorting' => [
                ['id' => '1084', 'title' => 'Apartments', 'difficulty' => 'easy'],
            ],
            'stack-monotonic-stack' => [
                ['id' => '1645', 'title' => 'Nearest Smaller Values', 'difficulty' => 'medium'],
            ],
            'top-k-heap' => [
                ['id' => '1164', 'title' => 'Room Allocation', 'difficulty' => 'medium'],
            ],
            'prefix-sum' => [
                ['id' => '1646', 'title' => 'Static Range Sum Queries', 'difficulty' => 'easy'],
                ['id' => '1652', 'title' => 'Forest Queries', 'difficulty' => 'easy'],
                ['id' => '1661', 'title' => 'Subarray Sums II', 'difficulty' => 'easy'],
            ],
            'greedy' => [
                ['id' => '1090', 'title' => 'Ferris Wheel', 'difficulty' => 'easy'],
                ['id' => '1629', 'title' => 'Movie Festival', 'difficulty' => 'easy'],
            ],
            'binary-search-on-answer' => [
                ['id' => '1620', 'title' => 'Factory Machines', 'difficulty' => 'easy'],
            ],
            'sweep-line-difference-array' => [
                ['id' => '1619', 'title' => 'Restaurant Customers', 'difficulty' => 'easy'],
            ],
            'knapsack-dp' => [
                ['id' => '1158', 'title' => 'Book Shop', 'difficulty' => 'medium'],
            ],
            '2d-dp' => [
                ['id' => '1638', 'title' => 'Grid Paths I', 'difficulty' => 'medium'],
                ['id' => '1639', 'title' => 'Edit Distance (CSES)', 'difficulty' => 'medium'],
            ],
            'divisibility-primes' => [
                ['id' => '1713', 'title' => 'Counting Divisors', 'difficulty' => 'medium'],
                ['id' => '1081', 'title' => 'Common Divisors', 'difficulty' => 'hard'],
            ],
            'modular-arithmetic' => [
                ['id' => '1095', 'title' => 'Exponentiation', 'difficulty' => 'medium'],
                ['id' => '1712', 'title' => 'Exponentiation II', 'difficulty' => 'medium'],
            ],
            'invariants-parity' => [
                ['id' => '1754', 'title' => 'Coin Piles', 'difficulty' => 'easy'],
            ],
            'topological-sort' => [
                ['id' => '1679', 'title' => 'Course Schedule (CSES)', 'difficulty' => 'medium'],
            ],
            'union-find' => [
                ['id' => '1676', 'title' => 'Road Construction', 'difficulty' => 'medium'],
            ],
            'trie' => [
                ['id' => '1731', 'title' => 'Word Combinations', 'difficulty' => 'hard'],
            ],
            'bit-manipulation' => [
                ['id' => '1623', 'title' => 'Apple Division', 'difficulty' => 'easy'],
                ['id' => '1146', 'title' => 'Counting Bits (CSES)', 'difficulty' => 'medium'],
            ],
            'two-heaps' => [
                ['id' => '1076', 'title' => 'Sliding Window Median (CSES)', 'difficulty' => 'hard'],
            ],
            'monotonic-queue' => [
                ['id' => '3221', 'title' => 'Sliding Window Minimum', 'difficulty' => 'medium'],
            ],
            'shortest-paths' => [
                ['id' => '1671', 'title' => 'Shortest Routes I', 'difficulty' => 'medium'],
                ['id' => '1672', 'title' => 'Shortest Routes II', 'difficulty' => 'medium'],
            ],
            'minimum-spanning-tree' => [
                ['id' => '1675', 'title' => 'Road Reparation', 'difficulty' => 'medium'],
            ],
            'tree-dp' => [
                ['id' => '1130', 'title' => 'Tree Matching', 'difficulty' => 'medium'],
                ['id' => '1131', 'title' => 'Tree Diameter', 'difficulty' => 'medium'],
            ],
            'bitmask-dp' => [
                ['id' => '1690', 'title' => 'Hamiltonian Flights', 'difficulty' => 'medium'],
            ],
            'interval-dp' => [
                ['id' => '1097', 'title' => 'Removal Game', 'difficulty' => 'medium'],
            ],
            'fenwick-tree' => [
                ['id' => '1648', 'title' => 'Dynamic Range Sum Queries', 'difficulty' => 'medium'],
            ],
            'segment-tree' => [
                ['id' => '1649', 'title' => 'Dynamic Range Minimum Queries', 'difficulty' => 'medium'],
                ['id' => '1143', 'title' => 'Hotel Queries', 'difficulty' => 'hard'],
            ],
            'combinatorics' => [
                ['id' => '1079', 'title' => 'Binomial Coefficients', 'difficulty' => 'medium'],
                ['id' => '1715', 'title' => 'Creating Strings II', 'difficulty' => 'medium'],
                ['id' => '1716', 'title' => 'Distributing Apples', 'difficulty' => 'medium'],
            ],
            'string-hashing' => [
                ['id' => '1753', 'title' => 'String Matching', 'difficulty' => 'hard'],
            ],
            'kmp-z-function' => [
                ['id' => '1732', 'title' => 'Finding Borders', 'difficulty' => 'hard'],
                ['id' => '1733', 'title' => 'Finding Periods', 'difficulty' => 'medium'],
                ['id' => '2107', 'title' => 'String Functions', 'difficulty' => 'hard'],
            ],
            'lazy-segment-tree' => [
                ['id' => '1651', 'title' => 'Range Update Queries', 'difficulty' => 'medium'],
                ['id' => '1735', 'title' => 'Range Updates and Sums', 'difficulty' => 'hard'],
            ],
            'binary-lifting-lca' => [
                ['id' => '1687', 'title' => 'Company Queries I', 'difficulty' => 'hard'],
                ['id' => '1688', 'title' => 'Company Queries II', 'difficulty' => 'medium'],
                ['id' => '1135', 'title' => 'Distance Queries', 'difficulty' => 'medium'],
            ],
            'digit-dp' => [
                ['id' => '2220', 'title' => 'Counting Numbers', 'difficulty' => 'hard'],
            ],
            'game-theory' => [
                ['id' => '1729', 'title' => 'Stick Game', 'difficulty' => 'medium'],
                ['id' => '1730', 'title' => 'Nim Game I', 'difficulty' => 'hard'],
                ['id' => '2207', 'title' => 'Grundy\'s Game', 'difficulty' => 'hard'],
            ],
            'meet-in-the-middle' => [
                ['id' => '1628', 'title' => 'Meet in the Middle', 'difficulty' => 'medium'],
            ],
            'max-flow-matching' => [
                ['id' => '1694', 'title' => 'Download Speed', 'difficulty' => 'hard'],
                ['id' => '1696', 'title' => 'School Dance', 'difficulty' => 'hard'],
            ],
            'scc-2-sat' => [
                ['id' => '1682', 'title' => 'Flight Routes Check', 'difficulty' => 'medium'],
                ['id' => '1683', 'title' => 'Planets and Kingdoms', 'difficulty' => 'hard'],
                ['id' => '1684', 'title' => 'Giant Pizza', 'difficulty' => 'hard'],
            ],
            'computational-geometry' => [
                ['id' => '2189', 'title' => 'Point Location Test', 'difficulty' => 'hard'],
                ['id' => '2190', 'title' => 'Line Segment Intersection', 'difficulty' => 'hard'],
                ['id' => '2195', 'title' => 'Convex Hull', 'difficulty' => 'hard'],
            ],
            'matrix-exponentiation' => [
                ['id' => '1722', 'title' => 'Fibonacci Numbers', 'difficulty' => 'hard'],
                ['id' => '1096', 'title' => 'Throwing Dice', 'difficulty' => 'hard'],
            ],
            'sqrt-decomposition-mos' => [
                ['id' => '1734', 'title' => 'Distinct Values Queries', 'difficulty' => 'hard'],
            ],
            'probability-expected-value' => [
                ['id' => '1725', 'title' => 'Dice Probability', 'difficulty' => 'hard'],
            ],
        ];
    }
}
