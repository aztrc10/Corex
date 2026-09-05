<?php

namespace Database\Seeders;

use App\Models\Pattern;
use App\Models\Problem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProblemSeeder extends Seeder
{
    /**
     * A handful of example problems per Tier 1/2 pattern (keyed by pattern slug). This is a starter
     * set, not the full NeetCode-150; the admin completes the catalog manually.
     *
     * @var array<string, list<array{title: string, difficulty: string, url: string}>>
     */
    private array $catalog = [
        'hashmap-hashset' => [
            ['title' => 'Two Sum', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/two-sum/'],
            ['title' => 'Group Anagrams', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/group-anagrams/'],
        ],
        'two-pointers' => [
            ['title' => 'Valid Palindrome', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-palindrome/'],
            ['title' => '3Sum', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/3sum/'],
        ],
        'sliding-window' => [
            ['title' => 'Best Time to Buy and Sell Stock', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/best-time-to-buy-and-sell-stock/'],
            ['title' => 'Longest Substring Without Repeating Characters', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/longest-substring-without-repeating-characters/'],
        ],
        'bfs-dfs' => [
            ['title' => 'Number of Islands', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/number-of-islands/'],
        ],
        'binary-search' => [
            ['title' => 'Binary Search', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/binary-search/'],
            ['title' => 'Search in Rotated Sorted Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/search-in-rotated-sorted-array/'],
        ],
        'dynamic-programming' => [
            ['title' => 'Climbing Stairs', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/climbing-stairs/'],
            ['title' => 'Coin Change', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/coin-change/'],
        ],
        'backtracking' => [
            ['title' => 'Subsets', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/subsets/'],
        ],
        'stack-monotonic-stack' => [
            ['title' => 'Valid Parentheses', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-parentheses/'],
            ['title' => 'Daily Temperatures', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/daily-temperatures/'],
        ],
        'merge-intervals' => [
            ['title' => 'Merge Intervals', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/merge-intervals/'],
        ],
        'top-k-heap' => [
            ['title' => 'Kth Largest Element in an Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/kth-largest-element-in-an-array/'],
        ],
        'prefix-sum' => [
            ['title' => 'Subarray Sum Equals K', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/subarray-sum-equals-k/'],
        ],
        'greedy' => [
            ['title' => 'Maximum Subarray', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/maximum-subarray/'],
        ],
        'fast-slow-pointers' => [
            ['title' => 'Linked List Cycle', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/linked-list-cycle/'],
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
