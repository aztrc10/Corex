<?php

namespace Database\Seeders;

use App\Services\Catalog\ProblemPlatform;

class LeetCodeProblemSeeder extends CatalogProblemSeeder
{
    protected function platform(): ProblemPlatform
    {
        return ProblemPlatform::LeetCode;
    }

    /**
     * LeetCode problems, keyed by their slug. None of them is LeetCode Premium.
     *
     * @return array<string, list<array{id: string, title: string, difficulty: string}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => 'two-sum', 'title' => 'Two Sum', 'difficulty' => 'easy'],
                ['id' => 'group-anagrams', 'title' => 'Group Anagrams', 'difficulty' => 'medium'],
                ['id' => 'valid-anagram', 'title' => 'Valid Anagram', 'difficulty' => 'easy'],
                ['id' => 'longest-consecutive-sequence', 'title' => 'Longest Consecutive Sequence', 'difficulty' => 'medium'],
            ],
            'two-pointers' => [
                ['id' => '3sum', 'title' => '3Sum', 'difficulty' => 'medium'],
                ['id' => 'valid-palindrome', 'title' => 'Valid Palindrome', 'difficulty' => 'easy'],
                ['id' => 'container-with-most-water', 'title' => 'Container With Most Water', 'difficulty' => 'medium'],
            ],
            'sliding-window' => [
                ['id' => 'longest-substring-without-repeating-characters', 'title' => 'Longest Substring Without Repeating Characters', 'difficulty' => 'medium'],
                ['id' => 'minimum-window-substring', 'title' => 'Minimum Window Substring', 'difficulty' => 'hard'],
                ['id' => 'best-time-to-buy-and-sell-stock', 'title' => 'Best Time to Buy and Sell Stock', 'difficulty' => 'easy'],
            ],
            'bfs-dfs' => [
                ['id' => 'number-of-islands', 'title' => 'Number of Islands', 'difficulty' => 'medium'],
                ['id' => 'rotting-oranges', 'title' => 'Rotting Oranges', 'difficulty' => 'medium'],
                ['id' => 'clone-graph', 'title' => 'Clone Graph', 'difficulty' => 'medium'],
                ['id' => 'course-schedule', 'title' => 'Course Schedule', 'difficulty' => 'medium'],
            ],
            'binary-search' => [
                ['id' => 'binary-search', 'title' => 'Binary Search', 'difficulty' => 'easy'],
                ['id' => 'search-in-rotated-sorted-array', 'title' => 'Search in Rotated Sorted Array', 'difficulty' => 'medium'],
                ['id' => 'find-minimum-in-rotated-sorted-array', 'title' => 'Find Minimum in Rotated Sorted Array', 'difficulty' => 'medium'],
            ],
            'dynamic-programming' => [
                ['id' => 'climbing-stairs', 'title' => 'Climbing Stairs', 'difficulty' => 'easy'],
                ['id' => 'house-robber', 'title' => 'House Robber', 'difficulty' => 'medium'],
                ['id' => 'coin-change', 'title' => 'Coin Change', 'difficulty' => 'medium'],
                ['id' => 'longest-increasing-subsequence', 'title' => 'Longest Increasing Subsequence', 'difficulty' => 'medium'],
            ],
            'backtracking' => [
                ['id' => 'subsets', 'title' => 'Subsets', 'difficulty' => 'medium'],
                ['id' => 'permutations', 'title' => 'Permutations', 'difficulty' => 'medium'],
                ['id' => 'n-queens', 'title' => 'N-Queens', 'difficulty' => 'hard'],
                ['id' => 'combination-sum', 'title' => 'Combination Sum', 'difficulty' => 'medium'],
                ['id' => 'word-search', 'title' => 'Word Search', 'difficulty' => 'medium'],
            ],
            'sorting' => [
                ['id' => 'largest-number', 'title' => 'Largest Number', 'difficulty' => 'medium'],
                ['id' => 'sort-characters-by-frequency', 'title' => 'Sort Characters By Frequency', 'difficulty' => 'medium'],
            ],
            'linked-list-manipulation' => [
                ['id' => 'reverse-linked-list', 'title' => 'Reverse Linked List', 'difficulty' => 'easy'],
                ['id' => 'merge-two-sorted-lists', 'title' => 'Merge Two Sorted Lists', 'difficulty' => 'easy'],
                ['id' => 'reorder-list', 'title' => 'Reorder List', 'difficulty' => 'medium'],
                ['id' => 'remove-nth-node-from-end-of-list', 'title' => 'Remove Nth Node From End of List', 'difficulty' => 'medium'],
                ['id' => 'add-two-numbers', 'title' => 'Add Two Numbers', 'difficulty' => 'medium'],
                ['id' => 'reverse-nodes-in-k-group', 'title' => 'Reverse Nodes in k-Group', 'difficulty' => 'hard'],
            ],
            'binary-tree-recursion' => [
                ['id' => 'maximum-depth-of-binary-tree', 'title' => 'Maximum Depth of Binary Tree', 'difficulty' => 'easy'],
                ['id' => 'diameter-of-binary-tree', 'title' => 'Diameter of Binary Tree', 'difficulty' => 'easy'],
                ['id' => 'validate-binary-search-tree', 'title' => 'Validate Binary Search Tree', 'difficulty' => 'medium'],
                ['id' => 'lowest-common-ancestor-of-a-binary-tree', 'title' => 'Lowest Common Ancestor of a Binary Tree', 'difficulty' => 'medium'],
                ['id' => 'invert-binary-tree', 'title' => 'Invert Binary Tree', 'difficulty' => 'easy'],
                ['id' => 'construct-binary-tree-from-preorder-and-inorder-traversal', 'title' => 'Construct Binary Tree from Preorder and Inorder Traversal', 'difficulty' => 'medium'],
            ],
            'stack-monotonic-stack' => [
                ['id' => 'valid-parentheses', 'title' => 'Valid Parentheses', 'difficulty' => 'easy'],
                ['id' => 'daily-temperatures', 'title' => 'Daily Temperatures', 'difficulty' => 'medium'],
                ['id' => 'largest-rectangle-in-histogram', 'title' => 'Largest Rectangle in Histogram', 'difficulty' => 'hard'],
                ['id' => 'min-stack', 'title' => 'Min Stack', 'difficulty' => 'medium'],
            ],
            'merge-intervals' => [
                ['id' => 'merge-intervals', 'title' => 'Merge Intervals', 'difficulty' => 'medium'],
                ['id' => 'insert-interval', 'title' => 'Insert Interval', 'difficulty' => 'medium'],
                ['id' => 'non-overlapping-intervals', 'title' => 'Non-overlapping Intervals', 'difficulty' => 'medium'],
            ],
            'top-k-heap' => [
                ['id' => 'kth-largest-element-in-an-array', 'title' => 'Kth Largest Element in an Array', 'difficulty' => 'medium'],
                ['id' => 'top-k-frequent-elements', 'title' => 'Top K Frequent Elements', 'difficulty' => 'medium'],
                ['id' => 'k-closest-points-to-origin', 'title' => 'K Closest Points to Origin', 'difficulty' => 'medium'],
            ],
            'prefix-sum' => [
                ['id' => 'range-sum-query-immutable', 'title' => 'Range Sum Query - Immutable', 'difficulty' => 'easy'],
                ['id' => 'subarray-sum-equals-k', 'title' => 'Subarray Sum Equals K', 'difficulty' => 'medium'],
            ],
            'greedy' => [
                ['id' => 'jump-game', 'title' => 'Jump Game', 'difficulty' => 'medium'],
                ['id' => 'gas-station', 'title' => 'Gas Station', 'difficulty' => 'medium'],
                ['id' => 'partition-labels', 'title' => 'Partition Labels', 'difficulty' => 'medium'],
                ['id' => 'maximum-subarray', 'title' => 'Maximum Subarray', 'difficulty' => 'medium'],
            ],
            'fast-slow-pointers' => [
                ['id' => 'linked-list-cycle', 'title' => 'Linked List Cycle', 'difficulty' => 'easy'],
                ['id' => 'middle-of-the-linked-list', 'title' => 'Middle of the Linked List', 'difficulty' => 'easy'],
                ['id' => 'linked-list-cycle-ii', 'title' => 'Linked List Cycle II', 'difficulty' => 'medium'],
                ['id' => 'find-the-duplicate-number', 'title' => 'Find the Duplicate Number', 'difficulty' => 'medium'],
                ['id' => 'happy-number', 'title' => 'Happy Number', 'difficulty' => 'easy'],
            ],
            'binary-search-on-answer' => [
                ['id' => 'koko-eating-bananas', 'title' => 'Koko Eating Bananas', 'difficulty' => 'medium'],
            ],
            'sweep-line-difference-array' => [
                ['id' => 'car-pooling', 'title' => 'Car Pooling', 'difficulty' => 'medium'],
                ['id' => 'corporate-flight-bookings', 'title' => 'Corporate Flight Bookings', 'difficulty' => 'medium'],
            ],
            'knapsack-dp' => [
                ['id' => 'partition-equal-subset-sum', 'title' => 'Partition Equal Subset Sum', 'difficulty' => 'medium'],
                ['id' => 'coin-change-ii', 'title' => 'Coin Change II', 'difficulty' => 'medium'],
            ],
            '2d-dp' => [
                ['id' => 'longest-common-subsequence', 'title' => 'Longest Common Subsequence', 'difficulty' => 'medium'],
                ['id' => 'edit-distance', 'title' => 'Edit Distance', 'difficulty' => 'medium'],
            ],
            'divisibility-primes' => [
                ['id' => 'count-primes', 'title' => 'Count Primes', 'difficulty' => 'medium'],
            ],
            'modular-arithmetic' => [
                ['id' => 'powx-n', 'title' => 'Pow(x, n)', 'difficulty' => 'medium'],
                ['id' => 'count-good-numbers', 'title' => 'Count Good Numbers', 'difficulty' => 'medium'],
            ],
            'invariants-parity' => [
                ['id' => 'minimum-cost-to-move-chips-to-the-same-position', 'title' => 'Minimum Cost to Move Chips to The Same Position', 'difficulty' => 'easy'],
            ],
            'topological-sort' => [
                ['id' => 'course-schedule', 'title' => 'Course Schedule', 'difficulty' => 'medium'],
                ['id' => 'course-schedule-ii', 'title' => 'Course Schedule II', 'difficulty' => 'medium'],
                ['id' => 'find-all-possible-recipes-from-given-supplies', 'title' => 'Find All Possible Recipes from Given Supplies', 'difficulty' => 'medium'],
            ],
            'union-find' => [
                ['id' => 'number-of-provinces', 'title' => 'Number of Provinces', 'difficulty' => 'medium'],
                ['id' => 'redundant-connection', 'title' => 'Redundant Connection', 'difficulty' => 'medium'],
            ],
            'trie' => [
                ['id' => 'implement-trie-prefix-tree', 'title' => 'Implement Trie (Prefix Tree)', 'difficulty' => 'medium'],
                ['id' => 'word-search-ii', 'title' => 'Word Search II', 'difficulty' => 'hard'],
                ['id' => 'design-add-and-search-words-data-structure', 'title' => 'Design Add and Search Words Data Structure', 'difficulty' => 'medium'],
            ],
            'bit-manipulation' => [
                ['id' => 'single-number', 'title' => 'Single Number', 'difficulty' => 'easy'],
                ['id' => 'counting-bits', 'title' => 'Counting Bits', 'difficulty' => 'easy'],
                ['id' => 'number-of-1-bits', 'title' => 'Number of 1 Bits', 'difficulty' => 'easy'],
            ],
            'two-heaps' => [
                ['id' => 'find-median-from-data-stream', 'title' => 'Find Median from Data Stream', 'difficulty' => 'hard'],
                ['id' => 'sliding-window-median', 'title' => 'Sliding Window Median', 'difficulty' => 'hard'],
            ],
            'k-way-merge' => [
                ['id' => 'merge-k-sorted-lists', 'title' => 'Merge k Sorted Lists', 'difficulty' => 'hard'],
                ['id' => 'find-k-pairs-with-smallest-sums', 'title' => 'Find K Pairs with Smallest Sums', 'difficulty' => 'medium'],
                ['id' => 'smallest-range-covering-elements-from-k-lists', 'title' => 'Smallest Range Covering Elements from K Lists', 'difficulty' => 'hard'],
                ['id' => 'kth-smallest-element-in-a-sorted-matrix', 'title' => 'Kth Smallest Element in a Sorted Matrix', 'difficulty' => 'medium'],
            ],
            'monotonic-queue' => [
                ['id' => 'sliding-window-maximum', 'title' => 'Sliding Window Maximum', 'difficulty' => 'hard'],
                ['id' => 'shortest-subarray-with-sum-at-least-k', 'title' => 'Shortest Subarray with Sum at Least K', 'difficulty' => 'hard'],
                ['id' => 'longest-continuous-subarray-with-absolute-diff-less-than-or-equal-to-limit', 'title' => 'Longest Continuous Subarray With Absolute Diff Less Than or Equal to Limit', 'difficulty' => 'medium'],
            ],
            'shortest-paths' => [
                ['id' => 'network-delay-time', 'title' => 'Network Delay Time', 'difficulty' => 'medium'],
                ['id' => 'path-with-minimum-effort', 'title' => 'Path With Minimum Effort', 'difficulty' => 'medium'],
                ['id' => 'cheapest-flights-within-k-stops', 'title' => 'Cheapest Flights Within K Stops', 'difficulty' => 'medium'],
            ],
            'minimum-spanning-tree' => [
                ['id' => 'min-cost-to-connect-all-points', 'title' => 'Min Cost to Connect All Points', 'difficulty' => 'medium'],
            ],
            'tree-dp' => [
                ['id' => 'house-robber-iii', 'title' => 'House Robber III', 'difficulty' => 'medium'],
                ['id' => 'binary-tree-maximum-path-sum', 'title' => 'Binary Tree Maximum Path Sum', 'difficulty' => 'hard'],
            ],
            'bitmask-dp' => [
                ['id' => 'partition-to-k-equal-sum-subsets', 'title' => 'Partition to K Equal Sum Subsets', 'difficulty' => 'medium'],
                ['id' => 'shortest-path-visiting-all-nodes', 'title' => 'Shortest Path Visiting All Nodes', 'difficulty' => 'hard'],
            ],
            'interval-dp' => [
                ['id' => 'burst-balloons', 'title' => 'Burst Balloons', 'difficulty' => 'hard'],
            ],
            'fenwick-tree' => [
                ['id' => 'range-sum-query-mutable', 'title' => 'Range Sum Query - Mutable', 'difficulty' => 'medium'],
                ['id' => 'count-of-smaller-numbers-after-self', 'title' => 'Count of Smaller Numbers After Self', 'difficulty' => 'hard'],
            ],
            'combinatorics' => [
                ['id' => 'count-ways-to-build-rooms-in-an-ant-colony', 'title' => 'Count Ways to Build Rooms in an Ant Colony', 'difficulty' => 'hard'],
            ],
            'string-hashing' => [
                ['id' => 'longest-duplicate-substring', 'title' => 'Longest Duplicate Substring', 'difficulty' => 'hard'],
            ],
            'kmp-z-function' => [
                ['id' => 'find-the-index-of-the-first-occurrence-in-a-string', 'title' => 'Find the Index of the First Occurrence in a String', 'difficulty' => 'easy'],
                ['id' => 'shortest-palindrome', 'title' => 'Shortest Palindrome', 'difficulty' => 'hard'],
            ],
            'binary-lifting-lca' => [
                ['id' => 'kth-ancestor-of-a-tree-node', 'title' => 'Kth Ancestor of a Tree Node', 'difficulty' => 'hard'],
            ],
            'digit-dp' => [
                ['id' => 'numbers-at-most-n-given-digit-set', 'title' => 'Numbers At Most N Given Digit Set', 'difficulty' => 'hard'],
                ['id' => 'count-of-integers', 'title' => 'Count of Integers', 'difficulty' => 'hard'],
            ],
            'game-theory' => [
                ['id' => 'nim-game', 'title' => 'Nim Game', 'difficulty' => 'easy'],
                ['id' => 'stone-game', 'title' => 'Stone Game', 'difficulty' => 'medium'],
            ],
            'meet-in-the-middle' => [
                ['id' => 'partition-array-into-two-arrays-to-minimize-sum-difference', 'title' => 'Partition Array Into Two Arrays to Minimize Sum Difference', 'difficulty' => 'hard'],
            ],
            'scc-2-sat' => [
                ['id' => 'critical-connections-in-a-network', 'title' => 'Critical Connections in a Network', 'difficulty' => 'hard'],
            ],
            'computational-geometry' => [
                ['id' => 'erect-the-fence', 'title' => 'Erect the Fence', 'difficulty' => 'hard'],
            ],
            'probability-expected-value' => [
                ['id' => 'knight-probability-in-chessboard', 'title' => 'Knight Probability in Chessboard', 'difficulty' => 'medium'],
                ['id' => 'new-21-game', 'title' => 'New 21 Game', 'difficulty' => 'medium'],
            ],
        ];
    }
}
