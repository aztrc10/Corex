# Pattern catalog proposal

Status: **proposal for review** (2026-09-28). Nothing is seeded yet. Once approved, `PatternSeeder`,
`ProblemSeeder` and a prerequisite seeder are updated from this document.

Corex schedules the **pattern**, not the problem: every pattern is one FSRS memory state per user. The
catalog therefore decides what a student can report and what the review queue asks them to recall. This
proposal extends the current 19 interview patterns so that students who train on Codeforces, AtCoder and
CSES can report their practice too.

## 1. Sources

- **Interview track (LeetCode):** the NeetCode roadmap categories and the Grokking the Coding Interview
  patterns. These are what the current catalog is built on.
- **Competitive track:** the official Codeforces problem tags, the USACO Guide divisions (Bronze → Platinum,
  used for ordering), the CSES Problem Set sections and the AtCoder Educational DP Contest.
- **Data:** every example problem below was checked against the platform's own problem list on 2026-09-28
  (Codeforces `problemset.problems` API, LeetCode `api/problems/all`, the CSES problem set page and the
  AtCoder Problems dataset). The checks covered the name, the LeetCode difficulty, the premium flag and
  the Codeforces rating. No example is LeetCode Premium.

## 2. What counts as a pattern

A candidate becomes a pattern only when all four hold:

1. **It can be named after solving.** A student can say "I solved it with X". That is exactly what the report
   form asks.
2. **The statement gives it away.** There is a recognizable trigger ("minimum X such that…", "modulo
   10⁹+7", "n ≤ 20"). Recognizing that trigger is the skill FSRS keeps alive.
3. **There is enough practice.** At least four free problems across the supported platforms.
4. **One state means one skill.** A single `dp` state would mix AtCoder DP A "Frog 1" with digit DP. The median
   Codeforces rating of the `dp` tag is 2200, so one retention number for all of it would mean nothing. Broad
   techniques are split into the variants students actually learn separately.

These Codeforces tags are **not** patterns, because they describe the problem or its format rather than a
technique: `implementation`, `brute force`, `constructive algorithms`, `interactive`, `expression parsing`,
`schedules` and `communication`. The `math` tag is too broad; it is split into concrete techniques
(divisibility, modular arithmetic, combinatorics, probability, matrix exponentiation).

## 3. What the Codeforces data says

Out of 11,245 tagged Codeforces problems (a problem can have several tags):

| Tag | Share | Median rating | In this proposal |
|---|---:|---:|---|
| greedy | 31.8% | 1600 | Greedy |
| math | 31.2% | 1700 | Split into five patterns (see §2) |
| implementation | 27.2% | 1400 | Not a pattern |
| dp | 22.6% | 2200 | Dynamic Programming + six DP variants |
| constructive algorithms | 18.9% | 1800 | Not a pattern (open question 1) |
| data structures | 18.3% | 2300 | Split: Fenwick Tree, Segment Tree, Lazy Segment Tree, Sqrt Decomposition… |
| brute force | 17.9% | 1700 | Not a pattern; the enumeration technique is Backtracking or Bitmask |
| binary search | 11.6% | 2000 | Binary Search + Binary Search on Answer |
| sortings | 11.2% | 1600 | Sorting |
| graphs / dfs and similar | 11.0% / 9.6% | 2300 / 2100 | BFS / DFS, Shortest Paths, MST, SCC / 2-SAT, Max Flow |
| trees | 8.7% | 2400 | Tree DP, Binary Lifting / LCA |
| number theory | 8.1% | 1900 | Divisibility & Primes, Modular Arithmetic |
| combinatorics | 7.5% | 2300 | Combinatorics |
| strings | 7.3% | 1600 | KMP / Z-function, String Hashing |
| bitmasks | 6.4% | 2200 | Bit Manipulation, Bitmask DP |
| two pointers | 5.9% | 1900 | Two Pointers, Sliding Window |
| geometry | 3.8% | 2200 | Computational Geometry |
| dsu | 3.7% | 2200 | Union-Find |
| games | 2.7% | 1900 | Game Theory |
| shortest paths | 2.6% | 2200 | Shortest Paths |
| probabilities | 2.4% | 2400 | Probability & Expected Value |
| hashing | 2.1% | 2300 | String Hashing |
| flows / graph matchings | 1.4% / 0.9% | 2600 / 2500 | Max Flow / Matching |
| matrices | 1.3% | 2500 | Matrix Exponentiation |
| meet-in-the-middle | 0.5% | 2500 | Meet in the Middle |
| 2-sat | 0.4% | 2400 | SCC / 2-SAT |

Two consequences for the product:

- **Three of the five largest tags are not techniques.** A Codeforces student will often solve a problem whose
  only tags are `implementation` or `constructive algorithms`. They either report it under the technique that
  actually cracked it, or do not report it at all. This is also why the pattern votes of the planned
  crowd-sourced candidates are valuable: they record which technique people actually used, which the tags do
  not.
- **Competitive topics start where interview topics end.** Most tags have a median rating of 2000 or more,
  well beyond interview level. That is why the proposal adds a fourth tier instead of cramming these topics
  into tier 3.

## 4. Tiers

| Tier | Name | Level | Size |
|---|---|---|---:|
| 1 | Foundations | LeetCode easy, Codeforces ≤ 1200, USACO Bronze | 10 |
| 2 | Core | LeetCode medium, Codeforces 1200–1600, USACO Silver | 12 |
| 3 | Advanced | LeetCode hard, Codeforces 1600–2000, USACO Gold | 17 |
| 4 | Competitive *(new)* | Codeforces 2000+, USACO Platinum | 11 |

Tier 4 holds only competitive patterns. The existing tier filter therefore doubles as "hide the competitive
material" for interview-focused students, without a new `track` column.

Adding tier 4 is a small change:
- **Backend:** `between:1,3` becomes `between:1,4` in `AdminPatternRequest`, `StorePatternRequest` and
  `UpdatePatternRequest`, together with their messages.
- **Frontend:** `tier: 1 | 2 | 3` in `features/patterns/types/patterns.ts` and `patternService.ts`, plus the
  options and the guard in `PatternFilters.vue`.
- **No change needed:** `TierChip` and the roadmap already take any number.

## 5. The catalog

- **Status:** *existing* patterns keep their name and slug, because reports and FSRS states reference them
  and the seeder upserts by slug.
- **Track:** Interview, Competitive or Both.
- **Prerequisites:** only informational edges on the roadmap and the pattern page. They lock nothing.
- **Descriptions:** the user-facing Spanish descriptions are written at seeding time, in the same plain style
  as the current ones.

### Tier 1 — Foundations

| Pattern | Status | Track | Prerequisites | Think of it when… |
|---|---|---|---|---|
| HashMap / HashSet | existing | Both | — | "have I seen this before?", counting, grouping in O(1) |
| Two Pointers | existing | Both | Sorting | pairs in sorted data, partitioning in place |
| Sliding Window | existing | Both | Two Pointers | best contiguous subarray / substring under a constraint |
| BFS / DFS | existing | Both | — | grids, connected components, fewest steps in an unweighted graph |
| Binary Search | existing | Both | — | looking something up in sorted data (lower / upper bound) |
| Dynamic Programming | existing, **narrowed to 1-D DP** | Both | — | the answer for `i` comes from answers for smaller `i` |
| Backtracking | existing | Both | — | generate every combination / permutation / placement, n ≤ 20 |
| Sorting | new | Both | — | ordering unlocks the solution: custom comparators, sort then scan |
| Linked List Manipulation | new | Interview | — | reversing, merging or splicing nodes in place |
| Binary Tree Recursion | new | Interview | — | a node's answer is built from its children's answers |

### Tier 2 — Core

| Pattern | Status | Track | Prerequisites | Think of it when… |
|---|---|---|---|---|
| Stack / Monotonic Stack | existing | Both | — | matching brackets, next greater / smaller element |
| Merge Intervals | existing | Both | Sorting | overlapping ranges |
| Top K (Heap) | existing | Both | — | k largest / smallest, repeatedly taking the best option |
| Prefix Sum | existing | Both | — | many range sums on static data, subarrays summing to k |
| Greedy | existing | Both | Sorting | a locally best choice provably never hurts (exchange argument) |
| Fast & Slow Pointers | existing | Interview | Linked List Manipulation | cycles, the middle of a list, duplicates as a functional graph |
| Binary Search on Answer | new | Both | Binary Search | "minimum X such that feasible(X)" with a monotonic check; also ternary search |
| Sweep Line / Difference Array | new | Both | Prefix Sum, Sorting | many range updates, events over time, maximum overlap |
| Knapsack DP | new | Both | Dynamic Programming | choosing items under a capacity (0/1, unbounded, subset sum) |
| 2D DP | new | Both | Dynamic Programming | two indices: two sequences (LCS, edit distance) or grid paths |
| Divisibility & Primes | new | Competitive | — | GCD / LCM, sieve, factorization, counting divisors |
| Modular Arithmetic | new | Competitive | — | "answer modulo 10⁹+7", fast exponentiation, modular inverse |

### Tier 3 — Advanced

| Pattern | Status | Track | Prerequisites | Think of it when… |
|---|---|---|---|---|
| Topological Sort | existing | Both | BFS / DFS | dependencies, ordering a DAG, cycles in a directed graph |
| Union-Find | existing | Both | — | merging groups online, connectivity, a cycle in an undirected graph |
| Trie | existing | Both | — | prefix queries, word dictionaries, maximum XOR (binary trie) |
| Bit Manipulation | existing | Both | — | XOR tricks, masks as subsets, counting set bits |
| Two Heaps | existing | Both | Top K (Heap) | a running median |
| K-way Merge | existing | Interview | Top K (Heap) | merging k sorted sources |
| Monotonic Queue | new | Both | Sliding Window, Stack / Monotonic Stack | window maximum / minimum in O(n) |
| Shortest Paths | new | Both | BFS / DFS, Top K (Heap) | weighted graphs: Dijkstra, 0-1 BFS, Bellman-Ford, Floyd-Warshall |
| Minimum Spanning Tree | new | Both | Union-Find, Sorting | connect everything at minimum cost (Kruskal, Prim) |
| Tree DP | new | Both | Dynamic Programming, BFS / DFS | a state per subtree: independent set, diameter, rerooting |
| Bitmask DP | new | Both | Dynamic Programming, Bit Manipulation | the state is a subset of ≤ 20 items (TSP, assignment) |
| Interval DP | new | Both | 2D DP | `dp[l][r]` built by merging sub-intervals |
| Fenwick Tree | new | Competitive | Prefix Sum | prefix sums with point updates, counting inversions |
| Segment Tree | new | Competitive | Prefix Sum | range min / sum / custom merge with point updates |
| Combinatorics | new | Competitive | Modular Arithmetic | counting arrangements: nCr mod p, stars and bars, inclusion–exclusion |
| String Hashing | new | Competitive | Modular Arithmetic, HashMap / HashSet | comparing substrings in O(1), distinct substrings |
| KMP / Z-function | new | Both | — | pattern matching, borders and periods of a string |

### Tier 4 — Competitive

| Pattern | Status | Track | Prerequisites | Think of it when… |
|---|---|---|---|---|
| Lazy Segment Tree | new | Competitive | Segment Tree | range updates together with range queries |
| Binary Lifting / LCA | new | Competitive | BFS / DFS, Bit Manipulation | k-th ancestor, distances and paths in a tree |
| Digit DP | new | Competitive | Dynamic Programming | count the numbers in [L, R] whose digits satisfy a property |
| Game Theory | new | Competitive | Dynamic Programming, Bit Manipulation | two optimal players: winning / losing states, Nim, Sprague–Grundy |
| Meet in the Middle | new | Competitive | Backtracking, Binary Search | n ≈ 40: enumerate both halves and combine |
| Max Flow / Matching | new | Competitive | BFS / DFS | capacities, disjoint paths, bipartite matching |
| SCC / 2-SAT | new | Competitive | Topological Sort | strongly connected components, condensation, boolean constraints, bridges |
| Computational Geometry | new | Competitive | Sorting | cross product, orientation, segment intersection, convex hull |
| Matrix Exponentiation | new | Competitive | Modular Arithmetic, Dynamic Programming | a linear recurrence with a huge n |
| Sqrt Decomposition / Mo's | new | Competitive | Prefix Sum, Sorting | offline range queries with no mergeable structure |
| Probability & Expected Value | new | Competitive | Dynamic Programming, Modular Arithmetic | expected steps, probability DP, answers as p·q⁻¹ mod m |

The graph has 50 patterns and 46 edges, with no cycles. No edge points to a higher tier.

## 6. Example problems

The catalog grows with use through the crowd-sourced candidates; these are the seed. Levels are
LeetCode difficulty, Codeforces rating, or the section for CSES and AtCoder.

### Tier 1

- **HashMap / HashSet:** LC 1 Two Sum (easy) · LC 49 Group Anagrams (medium) · CF 4C Registration System (1300) · CSES 1621 Distinct Numbers
- **Two Pointers:** LC 15 3Sum (medium) · CSES 1640 Sum of Two Values · CF 279B Books (1400)
- **Sliding Window:** LC 3 Longest Substring Without Repeating Characters (medium) · LC 76 Minimum Window Substring (hard) · CSES 2428 Distinct Values Subarrays II · CF 660C Hard Process (1600)
- **BFS / DFS:** LC 200 Number of Islands (medium) · LC 994 Rotting Oranges (medium) · CSES 1192 Counting Rooms · CSES 1193 Labyrinth · CF 580C Kefa and Park (1500)
- **Binary Search:** LC 704 Binary Search (easy) · LC 33 Search in Rotated Sorted Array (medium) · CF 706B Interesting drink (1100)
- **Dynamic Programming:** LC 70 Climbing Stairs (easy) · LC 198 House Robber (medium) · CSES 1633 Dice Combinations · CSES 1634 Minimizing Coins · AtCoder DP A Frog 1
- **Backtracking:** LC 78 Subsets (medium) · LC 46 Permutations (medium) · LC 51 N-Queens (hard) · CSES 1622 Creating Strings · CSES 1624 Chessboard and Queens
- **Sorting:** LC 179 Largest Number (medium) · LC 451 Sort Characters By Frequency (medium) · CF 1360B Honest Coach (800) · CF 405A Gravity Flip (900) · CSES 1084 Apartments
- **Linked List Manipulation:** LC 206 Reverse Linked List (easy) · LC 21 Merge Two Sorted Lists (easy) · LC 143 Reorder List (medium)
- **Binary Tree Recursion:** LC 104 Maximum Depth of Binary Tree (easy) · LC 543 Diameter of Binary Tree (easy) · LC 98 Validate Binary Search Tree (medium) · LC 236 Lowest Common Ancestor of a Binary Tree (medium)

### Tier 2

- **Stack / Monotonic Stack:** LC 20 Valid Parentheses (easy) · LC 739 Daily Temperatures (medium) · LC 84 Largest Rectangle in Histogram (hard) · CSES 1645 Nearest Smaller Values · CF 5C Longest Regular Bracket Sequence (1900)
- **Merge Intervals:** LC 56 Merge Intervals (medium) · LC 57 Insert Interval (medium) · LC 435 Non-overlapping Intervals (medium)
- **Top K (Heap):** LC 215 Kth Largest Element in an Array (medium) · LC 347 Top K Frequent Elements (medium) · LC 973 K Closest Points to Origin (medium) · CSES 1164 Room Allocation
- **Prefix Sum:** LC 303 Range Sum Query - Immutable (easy) · LC 560 Subarray Sum Equals K (medium) · CSES 1646 Static Range Sum Queries · CSES 1652 Forest Queries · CSES 1661 Subarray Sums II · CF 466C Number of Ways (1700)
- **Greedy:** LC 55 Jump Game (medium) · LC 134 Gas Station (medium) · LC 763 Partition Labels (medium) · CSES 1090 Ferris Wheel · CSES 1629 Movie Festival · CF 545D Queue (1300)
- **Fast & Slow Pointers:** LC 141 Linked List Cycle (easy) · LC 876 Middle of the Linked List (easy) · LC 142 Linked List Cycle II (medium) · LC 287 Find the Duplicate Number (medium)
- **Binary Search on Answer:** LC 875 Koko Eating Bananas (medium) · CSES 1620 Factory Machines · CF 1201C Maximum Median (1400)
- **Sweep Line / Difference Array:** LC 1094 Car Pooling (medium) · LC 1109 Corporate Flight Bookings (medium) · CSES 1619 Restaurant Customers · CF 816B Karen and Coffee (1400) · CF 276C Little Girl and Maximum Sum (1500)
- **Knapsack DP:** LC 416 Partition Equal Subset Sum (medium) · LC 518 Coin Change II (medium) · CSES 1158 Book Shop · AtCoder DP D Knapsack 1 · AtCoder DP E Knapsack 2
- **2D DP:** LC 1143 Longest Common Subsequence (medium) · LC 72 Edit Distance (medium) · CSES 1638 Grid Paths I · CSES 1639 Edit Distance · AtCoder DP F LCS · AtCoder DP H Grid 1
- **Divisibility & Primes:** LC 204 Count Primes (medium) · CF 26A Almost Prime (900) · CSES 1713 Counting Divisors · CSES 1081 Common Divisors
- **Modular Arithmetic:** LC 50 Pow(x, n) (medium) · LC 1922 Count Good Numbers (medium) · CSES 1095 Exponentiation · CSES 1712 Exponentiation II

### Tier 3

- **Topological Sort:** LC 207 Course Schedule (medium) · LC 210 Course Schedule II (medium) · LC 2115 Find All Possible Recipes from Given Supplies (medium) · CSES 1679 Course Schedule · CF 510C Fox And Names (1600)
- **Union-Find:** LC 547 Number of Provinces (medium) · LC 684 Redundant Connection (medium) · CSES 1676 Road Construction · CF 1167C News Distribution (1400)
- **Trie:** LC 208 Implement Trie (Prefix Tree) (medium) · LC 212 Word Search II (hard) · CSES 1731 Word Combinations · CF 706D Vasiliy's Multiset (1800)
- **Bit Manipulation:** LC 136 Single Number (easy) · LC 338 Counting Bits (easy) · CSES 1623 Apple Division · CSES 1146 Counting Bits · CF 1097B Petr and a Combination Lock (1200)
- **Two Heaps:** LC 295 Find Median from Data Stream (hard) · LC 480 Sliding Window Median (hard) · CSES 1076 Sliding Window Median
- **K-way Merge:** LC 23 Merge k Sorted Lists (hard) · LC 373 Find K Pairs with Smallest Sums (medium) · LC 632 Smallest Range Covering Elements from K Lists (hard)
- **Monotonic Queue:** LC 239 Sliding Window Maximum (hard) · LC 862 Shortest Subarray with Sum at Least K (hard) · CSES 3221 Sliding Window Minimum
- **Shortest Paths:** LC 743 Network Delay Time (medium) · LC 1631 Path With Minimum Effort (medium) · LC 787 Cheapest Flights Within K Stops (medium) · CSES 1671 Shortest Routes I · CSES 1672 Shortest Routes II · CF 20C Dijkstra? (1900)
- **Minimum Spanning Tree:** LC 1584 Min Cost to Connect All Points (medium) · CSES 1675 Road Reparation
- **Tree DP:** LC 337 House Robber III (medium) · LC 124 Binary Tree Maximum Path Sum (hard) · CSES 1130 Tree Matching · CSES 1131 Tree Diameter · AtCoder DP P Independent Set
- **Bitmask DP:** LC 698 Partition to K Equal Sum Subsets (medium) · LC 847 Shortest Path Visiting All Nodes (hard) · CSES 1690 Hamiltonian Flights · AtCoder DP O Matching
- **Interval DP:** LC 312 Burst Balloons (hard) · CSES 1097 Removal Game · AtCoder DP L Deque · AtCoder DP N Slimes
- **Fenwick Tree:** LC 307 Range Sum Query - Mutable (medium) · LC 315 Count of Smaller Numbers After Self (hard) · CSES 1648 Dynamic Range Sum Queries · CF 61E Enemy is weak (1900)
- **Segment Tree:** CSES 1649 Dynamic Range Minimum Queries · CSES 1143 Hotel Queries · CF 339D Xenia and Bit Operations (1700)
- **Combinatorics:** CSES 1079 Binomial Coefficients · CSES 1715 Creating Strings II · CSES 1716 Distributing Apples · CF 300C Beautiful Numbers (1800) · LC 1916 Count Ways to Build Rooms in an Ant Colony (hard)
- **String Hashing:** LC 1044 Longest Duplicate Substring (hard) · CSES 1753 String Matching · CF 271D Good Substrings (1800)
- **KMP / Z-function:** LC 28 Find the Index of the First Occurrence in a String (easy) · LC 214 Shortest Palindrome (hard) · CSES 1732 Finding Borders · CSES 1733 Finding Periods · CSES 2107 String Functions · CF 126B Password (1700)

### Tier 4

- **Lazy Segment Tree:** CSES 1651 Range Update Queries · CSES 1735 Range Updates and Sums · CF 52C Circular RMQ (2200) · AtCoder Library Practice K Range Affine Range Sum
- **Binary Lifting / LCA:** LC 1483 Kth Ancestor of a Tree Node (hard) · CSES 1687 Company Queries I · CSES 1688 Company Queries II · CSES 1135 Distance Queries · CF 1328E Tree Queries (1900)
- **Digit DP:** LC 902 Numbers At Most N Given Digit Set (hard) · LC 2719 Count of Integers (hard) · CSES 2220 Counting Numbers · AtCoder DP S Digit Sum
- **Game Theory:** LC 292 Nim Game (easy) · LC 877 Stone Game (medium) · CSES 1729 Stick Game · CSES 1730 Nim Game I · CSES 2207 Grundy's Game · AtCoder DP K Stones
- **Meet in the Middle:** LC 2035 Partition Array Into Two Arrays to Minimize Sum Difference (hard) · CSES 1628 Meet in the Middle · CF 888E Maximum Subsequence (1800)
- **Max Flow / Matching:** CSES 1694 Download Speed · CSES 1696 School Dance
- **SCC / 2-SAT:** LC 1192 Critical Connections in a Network (hard) · CSES 1682 Flight Routes Check · CSES 1683 Planets and Kingdoms · CSES 1684 Giant Pizza · CF 427C Checkposts (1700)
- **Computational Geometry:** LC 587 Erect the Fence (hard) · CSES 2189 Point Location Test · CSES 2190 Line Segment Intersection · CSES 2195 Convex Hull
- **Matrix Exponentiation:** CSES 1722 Fibonacci Numbers · CSES 1096 Throwing Dice · AtCoder DP R Walk
- **Sqrt Decomposition / Mo's:** CSES 1734 Distinct Values Queries · CF 86D Powerful array (2200) · CF 13E Holes (2700)
- **Probability & Expected Value:** LC 688 Knight Probability in Chessboard (medium) · LC 837 New 21 Game (medium) · CSES 1725 Dice Probability · AtCoder DP I Coins · AtCoder DP J Sushi · CF 148D Bag of mice (1800)

## 7. Changes to the current seed

- **Alien Dictionary (LC 269) is LeetCode Premium**, so most students cannot open it. It is replaced under
  Topological Sort by LC 2115 Find All Possible Recipes from Given Supplies.
- **Course Schedule (LC 207)** is seeded under BFS / DFS, but it is a cycle detection in a directed graph. It is
  linked to Topological Sort as well; a problem may belong to several patterns.
- **Dynamic Programming** keeps its name and slug, but its description narrows to 1-D DP. Coin Change and
  Longest Increasing Subsequence stay under it. Knapsack-style and two-sequence problems also move to the
  new variants.
- **Binary Search** narrows to searching sorted data. "Minimum X such that…" problems go to Binary Search on
  Answer.
- Seeded problems get their judge identity (`platform`, `external_id`) from their link: the `Problem` model
  derives it on every save. A Codeforces rating does not fit the `easy / medium / hard` enum: those problems are seeded
  with `difficulty = null` until a rating column exists.

## 8. Open questions

1. **Constructive algorithms (18.9% of Codeforces).** Proposal: no pattern; the student reports the technique
   behind the construction (Greedy, Bit Manipulation…). Alternative: a tier 2 "Invariants & Parity" pattern,
   the most reusable idea in that tag.
2. **Tier 3 holds 17 patterns.** The roadmap board should be checked with that many nodes in one tier.
   Monotonic Queue could move down to tier 2 if it feels crowded.
3. **Left out on purpose:** FFT, suffix array / automaton, heavy-light and centroid decomposition, and DP
   optimizations (convex hull trick, divide and conquer). All of them have a median rating of 2500 or more.
   Chinese remainder theorem folds into Modular Arithmetic. Any of them can be added later from the
   candidate votes.
