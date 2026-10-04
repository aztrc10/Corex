# Pattern catalog

Status: **seeded** (2026-10-03). `PatternSeeder` seeds the patterns, `PatternPrerequisiteSeeder` the
prerequisite edges, and `ProblemSeeder` the problems through one seeder per judge (`LeetCodeProblemSeeder`,
`CodeforcesProblemSeeder`, `CsesProblemSeeder`, `AtCoderProblemSeeder`). The seeders are the source of
truth; this document explains the choices behind them.

Corex schedules the **pattern**, not the problem: every pattern is one FSRS memory state per user. The
catalog therefore decides what a student can report and what the review queue asks them to recall. It
extends the original 19 interview patterns so that students who train on Codeforces, AtCoder and CSES can
report their practice too.

## 1. Sources

- **Interview track (LeetCode):** the NeetCode roadmap categories and the Grokking the Coding Interview
  patterns. These are what the current catalog is built on.
- **Competitive track:** the official Codeforces problem tags, the USACO Guide divisions (Bronze → Platinum,
  used for ordering), the CSES Problem Set sections and the AtCoder Educational DP Contest.
- **Data:** every seeded problem was checked against the platform's own problem list on 2026-10-03
  (Codeforces `problemset.problems` API, LeetCode `api/problems/all`, the CSES problem set page, the AtCoder
  Problems dataset with its difficulty estimates, and every AtCoder task link). The checks covered the name,
  the LeetCode difficulty, the premium flag and the Codeforces rating. No seeded problem is LeetCode Premium.
  The USACO Guide problem lists give the CSES difficulty (see §6).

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
`schedules` and `communication`. The most reusable idea behind `constructive algorithms` does get a pattern:
Invariants & Parity. The `math` tag is too broad; it is split into concrete techniques (divisibility, modular
arithmetic, combinatorics, probability, matrix exponentiation).

## 3. What the Codeforces data says

Out of 11,245 tagged Codeforces problems (a problem can have several tags):

| Tag | Share | Median rating | In this proposal |
|---|---:|---:|---|
| greedy | 31.8% | 1600 | Greedy |
| math | 31.2% | 1700 | Split into five patterns (see §2) |
| implementation | 27.2% | 1400 | Not a pattern |
| dp | 22.6% | 2200 | Dynamic Programming + six DP variants |
| constructive algorithms | 18.9% | 1800 | Not a pattern; its reusable idea is Invariants & Parity |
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
| 2 | Core | LeetCode medium, Codeforces 1200–1600, USACO Silver | 13 |
| 3 | Advanced | LeetCode hard, Codeforces 1600–2000, USACO Gold | 17 |
| 4 | Competitive *(new)* | Codeforces 2000+, USACO Platinum | 11 |

Tier 4 holds only competitive patterns. The existing tier filter therefore doubles as "hide the competitive
material" for interview-focused students, without a new `track` column.

Adding tier 4 was a small change:
- **Backend:** `between:1,4` in `Admin\AdminPatternRequest`, `Admin\StorePatternRequest`,
  `Admin\UpdatePatternRequest` and `User\UserPatternRequest`, together with their messages, the Scramble
  descriptions and the exported `api.json`.
- **Frontend:** `tier: 1 | 2 | 3 | 4` in `features/patterns` (types, `patternService.ts`, the options and the
  guard in `PatternFilters.vue`), `features/admin/types/admin.ts` (`Tier`, `TIER_OPTIONS`, `TIER_SEGMENTS`)
  and `features/Dashboard/types/dashboard.ts`; the roadmap names tier 4 "Competitivo".
- **No change needed:** `TierChip` and the roadmap board already take any number.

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
| Invariants & Parity | new | Competitive | — | "is it possible to reach…?": a sum, parity or remainder no operation changes |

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

The graph has 51 patterns and 46 edges, with no cycles. No edge points to a higher tier. Invariants &
Parity has no prerequisite.

## 6. Seeded problems

The catalog grows with use through the crowd-sourced candidates; the seed is a compact set of classics:
275 problems, at least four per pattern, spread over every judge the pattern is practiced on (LeetCode 116,
CSES 73, AtCoder 45, Codeforces 41). The per-judge seeders list them by pattern.

- **LeetCode:** the free NeetCode 150 problems of each topic, plus a few classics for the patterns NeetCode
  does not cover (sorting, sweep line, monotonic queue, digit DP…).
- **CSES:** the tasks that introduce each technique in its section of the Problem Set.
- **AtCoder:** the Educational DP Contest for the DP variants, the Library Practice Contest for the data
  structures, flows and 2-SAT, and well-known ABC/AGC problems for the rest.
- **Codeforces:** among the problems tagged with the technique, the most solved ones in the tier's rating band.

A problem belongs to every pattern it trains (Course Schedule is under BFS / DFS and Topological Sort).

**Difficulty.** Only LeetCode labels its problems `easy / medium / hard`, so the other judges are mapped onto
that scale:

| Judge | Easy | Medium | Hard |
|---|---|---|---|
| Codeforces (rating, kept in the seeder) | ≤ 1200 | 1300–1700 | ≥ 1800 |
| AtCoder (AtCoder Problems estimate) | < 800 | 800–1399 | ≥ 1400 |
| CSES (lowest USACO Guide division that lists it) | Bronze, or an easy Silver problem | Other Silver, or an easy Gold problem | Other Gold, Platinum, Advanced |

The Educational DP Contest and the Library Practice Contest have no estimate, and the USACO Guide does not
list every CSES task: those are set by hand in the seeder, from their place in the contest or the section.

## 7. Changes to the original seed

- **Alien Dictionary (LC 269) is LeetCode Premium**, so most students cannot open it. It is replaced under
  Topological Sort by LC 2115 Find All Possible Recipes from Given Supplies. A database seeded before keeps
  it until `migrate:fresh --seed`.
- **Course Schedule (LC 207)** is seeded under BFS / DFS, but it is a cycle detection in a directed graph. It is
  linked to Topological Sort as well; a problem may belong to several patterns.
- **Dynamic Programming** keeps its name and slug, but its description narrows to 1-D DP. Coin Change and
  Longest Increasing Subsequence stay under it. Knapsack-style and two-sequence problems also move to the
  new variants.
- **Binary Search** narrows to searching sorted data. "Minimum X such that…" problems go to Binary Search on
  Answer.
- The problem seeders upsert by judge identity (`platform`, `external_id`), not by slug, and rebuild every link
  from it. The slug still comes from the title and is unique, so a CSES task named like a LeetCode problem
  carries a "(CSES)" suffix: Course Schedule, Edit Distance, Counting Bits and Sliding Window Median.
- Every problem has a difficulty, mapped as in §6. A Codeforces problem keeps its rating in the seeder, ready
  for a rating column.
- `ProblemCandidateSeeder` (local demo candidates) needs problems outside the catalog, so it moved from AtCoder
  DP A, CSES 1640 and Codeforces 4C / 1360B, all seeded now, to AtCoder DP B, CSES 1641 and Codeforces
  2A / 545C.

## 8. Open questions

Constructive algorithms is settled: Invariants & Parity takes its most reusable idea (§2).

1. **Tier 3 holds 17 patterns.** The roadmap board should be checked with that many nodes in one tier.
   Monotonic Queue could move down to tier 2 if it feels crowded.
2. **Left out on purpose:** FFT, suffix array / automaton, heavy-light and centroid decomposition, and DP
   optimizations (convex hull trick, divide and conquer). All of them have a median rating of 2500 or more.
   Chinese remainder theorem folds into Modular Arithmetic. Any of them can be added later from the
   candidate votes.
