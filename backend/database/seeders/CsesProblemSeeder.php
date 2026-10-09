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
     * @return array<string, list<array{id: string, title: string, difficulty: string, also?: list<string>}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => '1621', 'title' => 'Distinct Numbers', 'difficulty' => 'easy'],
            ],
            'two-pointers' => [
                ['id' => '1640', 'title' => 'Sum of Two Values', 'difficulty' => 'easy', 'also' => ['hashmap-hashset']],
            ],
            'sliding-window' => [
                ['id' => '2428', 'title' => 'Distinct Values Subarrays II', 'difficulty' => 'medium'],
            ],
            'prefix-sum' => [
                ['id' => '1646', 'title' => 'Static Range Sum Queries', 'difficulty' => 'easy'],
                ['id' => '1652', 'title' => 'Forest Queries', 'difficulty' => 'easy'],
                ['id' => '1661', 'title' => 'Subarray Sums II', 'difficulty' => 'easy', 'also' => ['hashmap-hashset']],
                ['id' => '1662', 'title' => 'Subarray Divisibility', 'difficulty' => 'medium', 'also' => ['hashmap-hashset']],
            ],
            'sorting' => [
                ['id' => '1084', 'title' => 'Apartments', 'difficulty' => 'easy', 'also' => ['two-pointers']],
                ['id' => '1074', 'title' => 'Stick Lengths', 'difficulty' => 'easy', 'also' => ['greedy']],
            ],
            'monotonic-stack' => [
                ['id' => '1645', 'title' => 'Nearest Smaller Values', 'difficulty' => 'medium'],
            ],
            'heap-priority-queue' => [
                ['id' => '1164', 'title' => 'Room Allocation', 'difficulty' => 'medium', 'also' => ['sweep-line']],
            ],
            'greedy' => [
                ['id' => '1090', 'title' => 'Ferris Wheel', 'difficulty' => 'easy', 'also' => ['two-pointers']],
                ['id' => '1629', 'title' => 'Movie Festival', 'difficulty' => 'easy', 'also' => ['merge-intervals']],
            ],
            'binary-search-on-answer' => [
                ['id' => '1620', 'title' => 'Factory Machines', 'difficulty' => 'easy'],
                ['id' => '1085', 'title' => 'Array Division', 'difficulty' => 'medium'],
            ],
            'difference-array' => [
                ['id' => '1651', 'title' => 'Range Update Queries', 'difficulty' => 'medium', 'also' => ['fenwick-tree']],
            ],
            'graph-dfs' => [
                ['id' => '1192', 'title' => 'Counting Rooms', 'difficulty' => 'easy'],
                ['id' => '1666', 'title' => 'Building Roads', 'difficulty' => 'easy', 'also' => ['union-find']],
            ],
            'graph-bfs' => [
                ['id' => '1667', 'title' => 'Message Route', 'difficulty' => 'easy'],
                ['id' => '1193', 'title' => 'Labyrinth', 'difficulty' => 'medium'],
                ['id' => '1194', 'title' => 'Monsters', 'difficulty' => 'hard'],
            ],
            'backtracking' => [
                ['id' => '1622', 'title' => 'Creating Strings', 'difficulty' => 'easy'],
                ['id' => '1624', 'title' => 'Chessboard and Queens', 'difficulty' => 'easy'],
            ],
            '1-d-dp' => [
                ['id' => '1633', 'title' => 'Dice Combinations', 'difficulty' => 'medium'],
                ['id' => '1634', 'title' => 'Minimizing Coins', 'difficulty' => 'medium', 'also' => ['knapsack-dp']],
                ['id' => '1635', 'title' => 'Coin Combinations I', 'difficulty' => 'medium', 'also' => ['knapsack-dp']],
                ['id' => '1637', 'title' => 'Removing Digits', 'difficulty' => 'medium'],
            ],
            'bit-manipulation' => [
                ['id' => '1623', 'title' => 'Apple Division', 'difficulty' => 'easy', 'also' => ['backtracking']],
                ['id' => '1146', 'title' => 'Counting Bits (CSES)', 'difficulty' => 'medium'],
            ],
            'divisibility-primes' => [
                ['id' => '1713', 'title' => 'Counting Divisors', 'difficulty' => 'medium'],
                ['id' => '1081', 'title' => 'Common Divisors', 'difficulty' => 'hard'],
            ],
            'modular-arithmetic' => [
                ['id' => '1095', 'title' => 'Exponentiation', 'difficulty' => 'medium'],
                ['id' => '1712', 'title' => 'Exponentiation II', 'difficulty' => 'medium'],
                ['id' => '1082', 'title' => 'Sum of Divisors', 'difficulty' => 'hard', 'also' => ['divisibility-primes']],
            ],
            'invariants-parity' => [
                ['id' => '1754', 'title' => 'Coin Piles', 'difficulty' => 'easy'],
            ],
            'two-heaps' => [
                ['id' => '1076', 'title' => 'Sliding Window Median (CSES)', 'difficulty' => 'hard'],
                ['id' => '1077', 'title' => 'Sliding Window Cost', 'difficulty' => 'hard'],
            ],
            'monotonic-queue' => [
                ['id' => '3221', 'title' => 'Sliding Window Minimum', 'difficulty' => 'medium'],
            ],
            'trie' => [
                ['id' => '1731', 'title' => 'Word Combinations', 'difficulty' => 'hard', 'also' => ['1-d-dp']],
            ],
            'union-find' => [
                ['id' => '1676', 'title' => 'Road Construction', 'difficulty' => 'medium'],
            ],
            'topological-sort' => [
                ['id' => '1679', 'title' => 'Course Schedule (CSES)', 'difficulty' => 'medium'],
                ['id' => '1680', 'title' => 'Longest Flight Route', 'difficulty' => 'medium'],
                ['id' => '1681', 'title' => 'Game Routes', 'difficulty' => 'medium'],
            ],
            'bipartite-graphs' => [
                ['id' => '1668', 'title' => 'Building Teams', 'difficulty' => 'medium'],
            ],
            'dijkstra' => [
                ['id' => '1671', 'title' => 'Shortest Routes I', 'difficulty' => 'medium'],
                ['id' => '1195', 'title' => 'Flight Discount', 'difficulty' => 'medium'],
            ],
            'minimum-spanning-tree' => [
                ['id' => '1675', 'title' => 'Road Reparation', 'difficulty' => 'medium'],
            ],
            'sweep-line' => [
                ['id' => '1619', 'title' => 'Restaurant Customers', 'difficulty' => 'easy'],
            ],
            'knapsack-dp' => [
                ['id' => '1158', 'title' => 'Book Shop', 'difficulty' => 'medium'],
                ['id' => '1636', 'title' => 'Coin Combinations II', 'difficulty' => 'medium'],
                ['id' => '1745', 'title' => 'Money Sums', 'difficulty' => 'medium'],
            ],
            'grid-dp' => [
                ['id' => '1638', 'title' => 'Grid Paths I', 'difficulty' => 'medium'],
            ],
            'two-sequence-dp' => [
                ['id' => '1639', 'title' => 'Edit Distance (CSES)', 'difficulty' => 'medium'],
            ],
            'state-machine-dp' => [
                ['id' => '2413', 'title' => 'Counting Towers', 'difficulty' => 'hard'],
            ],
            'longest-increasing-subsequence' => [
                ['id' => '1145', 'title' => 'Increasing Subsequence', 'difficulty' => 'medium'],
            ],
            'tree-dp' => [
                ['id' => '1674', 'title' => 'Subordinates', 'difficulty' => 'easy'],
                ['id' => '1131', 'title' => 'Tree Diameter', 'difficulty' => 'medium'],
                ['id' => '1130', 'title' => 'Tree Matching', 'difficulty' => 'medium'],
            ],
            'ordered-set-multiset' => [
                ['id' => '1091', 'title' => 'Concert Tickets', 'difficulty' => 'medium'],
                ['id' => '1163', 'title' => 'Traffic Lights', 'difficulty' => 'medium'],
                ['id' => '1073', 'title' => 'Towers', 'difficulty' => 'medium'],
                ['id' => '2163', 'title' => 'Josephus Problem II', 'difficulty' => 'hard'],
            ],
            'functional-graphs' => [
                ['id' => '1751', 'title' => 'Planets Cycles', 'difficulty' => 'medium'],
                ['id' => '1750', 'title' => 'Planets Queries I', 'difficulty' => 'medium', 'also' => ['binary-lifting-lca']],
                ['id' => '1160', 'title' => 'Planets Queries II', 'difficulty' => 'hard', 'also' => ['binary-lifting-lca']],
            ],
            'bellman-ford' => [
                ['id' => '1673', 'title' => 'High Score', 'difficulty' => 'hard'],
                ['id' => '1197', 'title' => 'Cycle Finding', 'difficulty' => 'hard'],
            ],
            'floyd-warshall' => [
                ['id' => '1672', 'title' => 'Shortest Routes II', 'difficulty' => 'medium'],
            ],
            'interval-dp' => [
                ['id' => '1097', 'title' => 'Removal Game', 'difficulty' => 'medium', 'also' => ['game-theory']],
            ],
            'bitmask-dp' => [
                ['id' => '1690', 'title' => 'Hamiltonian Flights', 'difficulty' => 'medium'],
                ['id' => '1653', 'title' => 'Elevator Rides', 'difficulty' => 'hard'],
            ],
            'kmp-z-function' => [
                ['id' => '1753', 'title' => 'String Matching', 'difficulty' => 'medium', 'also' => ['string-hashing']],
                ['id' => '1733', 'title' => 'Finding Periods', 'difficulty' => 'medium'],
                ['id' => '1732', 'title' => 'Finding Borders', 'difficulty' => 'hard', 'also' => ['string-hashing']],
                ['id' => '2107', 'title' => 'String Functions', 'difficulty' => 'hard'],
            ],
            'bridges-articulation-points' => [
                ['id' => '2076', 'title' => 'Necessary Roads', 'difficulty' => 'medium'],
                ['id' => '2077', 'title' => 'Necessary Cities', 'difficulty' => 'medium'],
            ],
            'rerooting-dp' => [
                ['id' => '1132', 'title' => 'Tree Distances I', 'difficulty' => 'medium'],
                ['id' => '1133', 'title' => 'Tree Distances II', 'difficulty' => 'medium'],
            ],
            'fenwick-tree' => [
                ['id' => '1648', 'title' => 'Dynamic Range Sum Queries', 'difficulty' => 'medium', 'also' => ['segment-tree']],
                ['id' => '1144', 'title' => 'Salary Queries', 'difficulty' => 'hard', 'also' => ['segment-tree']],
            ],
            'segment-tree' => [
                ['id' => '1649', 'title' => 'Dynamic Range Minimum Queries', 'difficulty' => 'medium'],
                ['id' => '1143', 'title' => 'Hotel Queries', 'difficulty' => 'hard'],
                ['id' => '1190', 'title' => 'Subarray Sum Queries', 'difficulty' => 'hard'],
            ],
            'sparse-table' => [
                ['id' => '1647', 'title' => 'Static Range Minimum Queries', 'difficulty' => 'medium'],
            ],
            'combinatorics' => [
                ['id' => '1079', 'title' => 'Binomial Coefficients', 'difficulty' => 'medium'],
                ['id' => '1715', 'title' => 'Creating Strings II', 'difficulty' => 'medium'],
                ['id' => '1716', 'title' => 'Distributing Apples', 'difficulty' => 'medium'],
                ['id' => '2064', 'title' => 'Bracket Sequences I', 'difficulty' => 'hard'],
            ],
            'string-hashing' => [
                ['id' => '2420', 'title' => 'Palindrome Queries', 'difficulty' => 'hard', 'also' => ['segment-tree']],
            ],
            'strongly-connected-components' => [
                ['id' => '1682', 'title' => 'Flight Routes Check', 'difficulty' => 'medium'],
                ['id' => '1683', 'title' => 'Planets and Kingdoms', 'difficulty' => 'hard'],
                ['id' => '1686', 'title' => 'Coin Collector', 'difficulty' => 'hard', 'also' => ['topological-sort']],
            ],
            'binary-lifting-lca' => [
                ['id' => '1688', 'title' => 'Company Queries II', 'difficulty' => 'medium'],
                ['id' => '1135', 'title' => 'Distance Queries', 'difficulty' => 'medium'],
                ['id' => '1687', 'title' => 'Company Queries I', 'difficulty' => 'hard'],
            ],
            'euler-tour' => [
                ['id' => '1137', 'title' => 'Subtree Queries', 'difficulty' => 'medium', 'also' => ['fenwick-tree']],
                ['id' => '1138', 'title' => 'Path Queries', 'difficulty' => 'hard', 'also' => ['fenwick-tree', 'heavy-light-decomposition']],
            ],
            'digit-dp' => [
                ['id' => '2220', 'title' => 'Counting Numbers', 'difficulty' => 'hard'],
            ],
            'game-theory' => [
                ['id' => '1729', 'title' => 'Stick Game', 'difficulty' => 'medium'],
                ['id' => '1730', 'title' => 'Nim Game I', 'difficulty' => 'hard', 'also' => ['bit-manipulation']],
                ['id' => '1098', 'title' => 'Nim Game II', 'difficulty' => 'hard'],
                ['id' => '2207', 'title' => 'Grundy\'s Game', 'difficulty' => 'hard'],
            ],
            'meet-in-the-middle' => [
                ['id' => '1628', 'title' => 'Meet in the Middle', 'difficulty' => 'medium'],
            ],
            'probability-expected-value' => [
                ['id' => '1725', 'title' => 'Dice Probability', 'difficulty' => 'hard'],
                ['id' => '1726', 'title' => 'Moving Robots', 'difficulty' => 'hard'],
            ],
            'lazy-segment-tree' => [
                ['id' => '1735', 'title' => 'Range Updates and Sums', 'difficulty' => 'hard'],
                ['id' => '1736', 'title' => 'Polynomial Queries', 'difficulty' => 'hard'],
            ],
            '2-sat' => [
                ['id' => '1684', 'title' => 'Giant Pizza', 'difficulty' => 'hard'],
            ],
            'max-flow-matching' => [
                ['id' => '1694', 'title' => 'Download Speed', 'difficulty' => 'hard'],
                ['id' => '1695', 'title' => 'Police Chase', 'difficulty' => 'hard'],
                ['id' => '1696', 'title' => 'School Dance', 'difficulty' => 'hard'],
                ['id' => '1711', 'title' => 'Distinct Routes', 'difficulty' => 'hard'],
            ],
            'min-cost-flow' => [
                ['id' => '2121', 'title' => 'Parcel Delivery', 'difficulty' => 'hard'],
                ['id' => '2129', 'title' => 'Task Assignment', 'difficulty' => 'hard'],
            ],
            'matrix-exponentiation' => [
                ['id' => '1722', 'title' => 'Fibonacci Numbers', 'difficulty' => 'hard'],
                ['id' => '1096', 'title' => 'Throwing Dice', 'difficulty' => 'hard'],
                ['id' => '1723', 'title' => 'Graph Paths I', 'difficulty' => 'hard'],
                ['id' => '1724', 'title' => 'Graph Paths II', 'difficulty' => 'hard'],
            ],
            'mos-algorithm' => [
                ['id' => '1734', 'title' => 'Distinct Values Queries', 'difficulty' => 'hard', 'also' => ['fenwick-tree']],
            ],
            'computational-geometry' => [
                ['id' => '2189', 'title' => 'Point Location Test', 'difficulty' => 'hard'],
                ['id' => '2190', 'title' => 'Line Segment Intersection', 'difficulty' => 'hard'],
                ['id' => '2191', 'title' => 'Polygon Area', 'difficulty' => 'hard'],
                ['id' => '2195', 'title' => 'Convex Hull', 'difficulty' => 'hard'],
            ],
            'eulerian-path' => [
                ['id' => '1691', 'title' => 'Mail Delivery', 'difficulty' => 'hard'],
                ['id' => '1693', 'title' => 'Teleporters Path', 'difficulty' => 'hard'],
                ['id' => '1692', 'title' => 'De Bruijn Sequence', 'difficulty' => 'hard'],
            ],
            'heavy-light-decomposition' => [
                ['id' => '2134', 'title' => 'Path Queries II', 'difficulty' => 'hard'],
            ],
            'centroid-decomposition' => [
                ['id' => '2079', 'title' => 'Finding a Centroid', 'difficulty' => 'medium'],
                ['id' => '2080', 'title' => 'Fixed-Length Paths I', 'difficulty' => 'hard'],
                ['id' => '2081', 'title' => 'Fixed-Length Paths II', 'difficulty' => 'hard'],
            ],
            'small-to-large-merging' => [
                ['id' => '1139', 'title' => 'Distinct Colors', 'difficulty' => 'hard'],
            ],
            'convex-hull-trick' => [
                ['id' => '2084', 'title' => 'Monster Game I', 'difficulty' => 'hard'],
                ['id' => '2085', 'title' => 'Monster Game II', 'difficulty' => 'hard'],
            ],
            'sos-dp' => [
                ['id' => '1654', 'title' => 'SOS Bit Problem', 'difficulty' => 'hard'],
            ],
            'fft-ntt' => [
                ['id' => '2111', 'title' => 'Apples and Bananas', 'difficulty' => 'hard'],
                ['id' => '2112', 'title' => 'One Bit Positions', 'difficulty' => 'hard'],
                ['id' => '2113', 'title' => 'Signal Processing', 'difficulty' => 'hard'],
            ],
            'suffix-array-automaton' => [
                ['id' => '2105', 'title' => 'Distinct Substrings', 'difficulty' => 'hard'],
                ['id' => '2106', 'title' => 'Repeating Substring', 'difficulty' => 'hard'],
                ['id' => '2108', 'title' => 'Substring Order I', 'difficulty' => 'hard'],
                ['id' => '2109', 'title' => 'Substring Order II', 'difficulty' => 'hard'],
            ],
            'aho-corasick' => [
                ['id' => '2102', 'title' => 'Finding Patterns', 'difficulty' => 'hard'],
                ['id' => '2103', 'title' => 'Counting Patterns', 'difficulty' => 'hard'],
                ['id' => '2104', 'title' => 'Pattern Positions', 'difficulty' => 'hard'],
            ],
            'manacher' => [
                ['id' => '1111', 'title' => 'Longest Palindrome', 'difficulty' => 'hard'],
            ],
        ];
    }
}
