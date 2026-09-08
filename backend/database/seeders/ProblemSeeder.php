<?php

namespace Database\Seeders;

use App\Models\Pattern;
use App\Models\Problem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProblemSeeder extends Seeder
{
    /**
     * A handful of example problems per pattern (keyed by pattern slug), covering all tiers. This is
     * a starter set, not the full NeetCode-150; the admin completes the catalog manually.
     *
     * @var array<string, list<array{title: string, difficulty: string, url: string}>>
     */
    private array $catalog = [
        'hashmap-hashset' => [
            ['title' => 'Two Sum', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/two-sum/'],
            ['title' => 'Group Anagrams', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/group-anagrams/'],
            ['title' => 'Valid Anagram', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-anagram/'],
            ['title' => 'Longest Consecutive Sequence', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/longest-consecutive-sequence/'],
        ],
        'two-pointers' => [
            ['title' => 'Valid Palindrome', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-palindrome/'],
            ['title' => '3Sum', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/3sum/'],
            ['title' => 'Container With Most Water', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/container-with-most-water/'],
        ],
        'sliding-window' => [
            ['title' => 'Best Time to Buy and Sell Stock', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/best-time-to-buy-and-sell-stock/'],
            ['title' => 'Longest Substring Without Repeating Characters', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/longest-substring-without-repeating-characters/'],
            ['title' => 'Minimum Window Substring', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/minimum-window-substring/'],
        ],
        'bfs-dfs' => [
            ['title' => 'Number of Islands', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/number-of-islands/'],
            ['title' => 'Clone Graph', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/clone-graph/'],
            ['title' => 'Course Schedule', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/course-schedule/'],
        ],
        'binary-search' => [
            ['title' => 'Binary Search', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/binary-search/'],
            ['title' => 'Search in Rotated Sorted Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/search-in-rotated-sorted-array/'],
            ['title' => 'Find Minimum in Rotated Sorted Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/find-minimum-in-rotated-sorted-array/'],
        ],
        'dynamic-programming' => [
            ['title' => 'Climbing Stairs', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/climbing-stairs/'],
            ['title' => 'Coin Change', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/coin-change/'],
            ['title' => 'Longest Increasing Subsequence', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/longest-increasing-subsequence/'],
        ],
        'backtracking' => [
            ['title' => 'Subsets', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/subsets/'],
            ['title' => 'Combination Sum', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/combination-sum/'],
            ['title' => 'Word Search', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/word-search/'],
        ],
        'stack-monotonic-stack' => [
            ['title' => 'Valid Parentheses', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-parentheses/'],
            ['title' => 'Daily Temperatures', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/daily-temperatures/'],
            ['title' => 'Min Stack', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/min-stack/'],
        ],
        'merge-intervals' => [
            ['title' => 'Merge Intervals', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/merge-intervals/'],
            ['title' => 'Insert Interval', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/insert-interval/'],
        ],
        'top-k-heap' => [
            ['title' => 'Kth Largest Element in an Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/kth-largest-element-in-an-array/'],
            ['title' => 'Top K Frequent Elements', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/top-k-frequent-elements/'],
        ],
        'prefix-sum' => [
            ['title' => 'Subarray Sum Equals K', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/subarray-sum-equals-k/'],
            ['title' => 'Range Sum Query - Immutable', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/range-sum-query-immutable/'],
        ],
        'greedy' => [
            ['title' => 'Maximum Subarray', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/maximum-subarray/'],
            ['title' => 'Jump Game', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/jump-game/'],
        ],
        'fast-slow-pointers' => [
            ['title' => 'Linked List Cycle', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/linked-list-cycle/'],
            ['title' => 'Middle of the Linked List', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/middle-of-the-linked-list/'],
        ],
        'topological-sort' => [
            ['title' => 'Course Schedule II', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/course-schedule-ii/'],
            ['title' => 'Alien Dictionary', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/alien-dictionary/'],
        ],
        'union-find' => [
            ['title' => 'Number of Provinces', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/number-of-provinces/'],
            ['title' => 'Redundant Connection', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/redundant-connection/'],
        ],
        'trie' => [
            ['title' => 'Implement Trie (Prefix Tree)', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/implement-trie-prefix-tree/'],
            ['title' => 'Design Add and Search Words Data Structure', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/design-add-and-search-words-data-structure/'],
        ],
        'bit-manipulation' => [
            ['title' => 'Single Number', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/single-number/'],
            ['title' => 'Number of 1 Bits', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/number-of-1-bits/'],
        ],
        'two-heaps' => [
            ['title' => 'Find Median from Data Stream', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/find-median-from-data-stream/'],
        ],
        'k-way-merge' => [
            ['title' => 'Merge k Sorted Lists', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/merge-k-sorted-lists/'],
        ],
    ];

    public function run(): void
    {
        foreach ($this->catalog as $patternSlug => $problems) {
            $pattern = Pattern::where('slug', $patternSlug)->first();

            if (! $pattern) {
                continue;
            }

            foreach ($problems as $data) {
                $problem = Problem::updateOrCreate(
                    ['slug' => Str::slug($data['title'])],
                    [
                        'title' => $data['title'],
                        'url' => $data['url'],
                        'difficulty' => $data['difficulty'],
                    ],
                );

                $pattern->problems()->syncWithoutDetaching($problem);
            }
        }
    }
}
