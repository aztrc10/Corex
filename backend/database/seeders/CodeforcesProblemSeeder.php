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
     * @return array<string, list<array{id: string, title: string, rating: int, also?: list<string>}>>
     */
    protected function catalog(): array
    {
        return [
            'hashmap-hashset' => [
                ['id' => '4C', 'title' => 'Registration System', 'rating' => 1300],
            ],
            'sliding-window' => [
                ['id' => '279B', 'title' => 'Books', 'rating' => 1400, 'also' => ['two-pointers']],
                ['id' => '660C', 'title' => 'Hard Process', 'rating' => 1600],
            ],
            'prefix-sum' => [
                ['id' => '313B', 'title' => 'Ilya and Queries', 'rating' => 1100],
                ['id' => '466C', 'title' => 'Number of Ways', 'rating' => 1700],
            ],
            'sorting' => [
                ['id' => '1360B', 'title' => 'Honest Coach', 'rating' => 800],
                ['id' => '405A', 'title' => 'Gravity Flip', 'rating' => 900],
            ],
            'binary-search' => [
                ['id' => '706B', 'title' => 'Interesting drink', 'rating' => 1100],
            ],
            'stack' => [
                ['id' => '343B', 'title' => 'Alternating Current', 'rating' => 1600],
                ['id' => '5C', 'title' => 'Longest Regular Bracket Sequence', 'rating' => 1900],
            ],
            'monotonic-stack' => [
                ['id' => '1313C2', 'title' => 'Skyscrapers (hard version)', 'rating' => 1900],
                ['id' => '547B', 'title' => 'Mike and Feet', 'rating' => 1900],
            ],
            'heap-priority-queue' => [
                ['id' => '1526C2', 'title' => 'Potions (Hard Version)', 'rating' => 1600, 'also' => ['greedy']],
            ],
            'merge-intervals' => [
                ['id' => '1029C', 'title' => 'Maximal Intersection', 'rating' => 1600],
            ],
            'greedy' => [
                ['id' => '545D', 'title' => 'Queue', 'rating' => 1300],
            ],
            'binary-search-on-answer' => [
                ['id' => '1201C', 'title' => 'Maximum Median', 'rating' => 1400],
                ['id' => '371C', 'title' => 'Hamburgers', 'rating' => 1600],
            ],
            'difference-array' => [
                ['id' => '295A', 'title' => 'Greg and Array', 'rating' => 1400],
                ['id' => '816B', 'title' => 'Karen and Coffee', 'rating' => 1400, 'also' => ['prefix-sum']],
                ['id' => '276C', 'title' => 'Little Girl and Maximum Sum', 'rating' => 1500, 'also' => ['sorting']],
            ],
            'graph-dfs' => [
                ['id' => '977E', 'title' => 'Cyclic Components', 'rating' => 1500],
                ['id' => '580C', 'title' => 'Kefa and Park', 'rating' => 1500],
            ],
            '1-d-dp' => [
                ['id' => '189A', 'title' => 'Cut Ribbon', 'rating' => 1300],
                ['id' => '455A', 'title' => 'Boredom', 'rating' => 1500],
            ],
            'bit-manipulation' => [
                ['id' => '579A', 'title' => 'Raising Bacteria', 'rating' => 1000],
                ['id' => '1097B', 'title' => 'Petr and a Combination Lock', 'rating' => 1200],
            ],
            'divisibility-primes' => [
                ['id' => '26A', 'title' => 'Almost Prime', 'rating' => 900],
                ['id' => '230B', 'title' => 'T-primes', 'rating' => 1300],
            ],
            'modular-arithmetic' => [
                ['id' => '1514B', 'title' => 'AND 0, Sum Big', 'rating' => 1200, 'also' => ['combinatorics']],
            ],
            'invariants-parity' => [
                ['id' => '1669C', 'title' => 'Odd/Even Increments', 'rating' => 800],
                ['id' => '1360C', 'title' => 'Similar Pairs', 'rating' => 1100],
                ['id' => '1201B', 'title' => 'Zero Array', 'rating' => 1500],
            ],
            'monotonic-queue' => [
                ['id' => '940E', 'title' => 'Cashback', 'rating' => 2000, 'also' => ['1-d-dp']],
            ],
            'trie' => [
                ['id' => '706D', 'title' => 'Vasiliy\'s Multiset', 'rating' => 1800],
                ['id' => '923C', 'title' => 'Perfect Security', 'rating' => 1800],
            ],
            'union-find' => [
                ['id' => '1167C', 'title' => 'News Distribution', 'rating' => 1400],
                ['id' => '25D', 'title' => 'Roads not only in Berland', 'rating' => 1900],
            ],
            'topological-sort' => [
                ['id' => '510C', 'title' => 'Fox And Names', 'rating' => 1600],
            ],
            'implicit-graphs' => [
                ['id' => '520B', 'title' => 'Two Buttons', 'rating' => 1400],
                ['id' => '1272E', 'title' => 'Nearest Opposite Parity', 'rating' => 1900],
            ],
            'bipartite-graphs' => [
                ['id' => '862B', 'title' => 'Mahmoud and Ehab and the bipartiteness', 'rating' => 1300],
                ['id' => '687A', 'title' => 'NP-Hard Problem', 'rating' => 1500],
            ],
            'dijkstra' => [
                ['id' => '20C', 'title' => 'Dijkstra?', 'rating' => 1900],
            ],
            'minimum-spanning-tree' => [
                ['id' => '1095F', 'title' => 'Make It Connected', 'rating' => 1900],
                ['id' => '609E', 'title' => 'Minimum spanning tree for each edge', 'rating' => 2100, 'also' => ['binary-lifting-lca']],
            ],
            'sweep-line' => [
                ['id' => '1420D', 'title' => 'Rescue Nibel!', 'rating' => 1800, 'also' => ['combinatorics']],
            ],
            'state-machine-dp' => [
                ['id' => '698A', 'title' => 'Vacations', 'rating' => 1400],
            ],
            'longest-increasing-subsequence' => [
                ['id' => '340D', 'title' => 'Bubble Sort Graph', 'rating' => 1500],
            ],
            'tree-dp' => [
                ['id' => '1153D', 'title' => 'Serval and Rooted Tree', 'rating' => 1900],
            ],
            'ordered-set-multiset' => [
                ['id' => '1041C', 'title' => 'Coffee Break', 'rating' => 1600],
            ],
            'functional-graphs' => [
                ['id' => '1020B', 'title' => 'Badge', 'rating' => 1000],
            ],
            'bellman-ford' => [
                ['id' => '241E', 'title' => 'Flights', 'rating' => 2600],
            ],
            'floyd-warshall' => [
                ['id' => '295B', 'title' => 'Greg and Graph', 'rating' => 1700],
                ['id' => '25C', 'title' => 'Roads in Berland', 'rating' => 1900],
            ],
            'interval-dp' => [
                ['id' => '1132F', 'title' => 'Clear the String', 'rating' => 2000],
            ],
            'bitmask-dp' => [
                ['id' => '580D', 'title' => 'Kefa and Dishes', 'rating' => 1800],
            ],
            'kmp-z-function' => [
                ['id' => '126B', 'title' => 'Password', 'rating' => 1700],
            ],
            'bridges-articulation-points' => [
                ['id' => '118E', 'title' => 'Bertown roads', 'rating' => 2000],
                ['id' => '1000E', 'title' => 'We Need More Bosses', 'rating' => 2100],
            ],
            'rerooting-dp' => [
                ['id' => '1092F', 'title' => 'Tree with Maximum Cost', 'rating' => 1900],
                ['id' => '1187E', 'title' => 'Tree Painting', 'rating' => 2100],
            ],
            'fenwick-tree' => [
                ['id' => '1676H2', 'title' => 'Maximum Crossings (Hard Version)', 'rating' => 1500],
                ['id' => '61E', 'title' => 'Enemy is weak', 'rating' => 1900],
            ],
            'segment-tree' => [
                ['id' => '339D', 'title' => 'Xenia and Bit Operations', 'rating' => 1700],
                ['id' => '380C', 'title' => 'Sereja and Brackets', 'rating' => 2000],
            ],
            'sparse-table' => [
                ['id' => '1548B', 'title' => 'Integers Have Friends', 'rating' => 1800, 'also' => ['binary-search']],
                ['id' => '1547F', 'title' => 'Array Stabilization (GCD version)', 'rating' => 1900, 'also' => ['binary-search']],
                ['id' => '514D', 'title' => 'R2D2 and Droid Army', 'rating' => 2000, 'also' => ['sliding-window']],
                ['id' => '689D', 'title' => 'Friends and Subsequences', 'rating' => 2100, 'also' => ['binary-search']],
                ['id' => '1454F', 'title' => 'Array Partition', 'rating' => 2100],
            ],
            'combinatorics' => [
                ['id' => '300C', 'title' => 'Beautiful Numbers', 'rating' => 1800],
            ],
            'string-hashing' => [
                ['id' => '271D', 'title' => 'Good Substrings', 'rating' => 1800],
                ['id' => '1200E', 'title' => 'Compress Words', 'rating' => 2000, 'also' => ['kmp-z-function']],
            ],
            'strongly-connected-components' => [
                ['id' => '427C', 'title' => 'Checkposts', 'rating' => 1700],
                ['id' => '999E', 'title' => 'Reachability from the Capital', 'rating' => 2000],
            ],
            'binary-lifting-lca' => [
                ['id' => '1328E', 'title' => 'Tree Queries', 'rating' => 1900],
            ],
            'euler-tour' => [
                ['id' => '1076E', 'title' => 'Vasya and a Tree', 'rating' => 1900],
                ['id' => '383C', 'title' => 'Propagating tree', 'rating' => 2000, 'also' => ['fenwick-tree']],
                ['id' => '620E', 'title' => 'New Year Tree', 'rating' => 2100, 'also' => ['lazy-segment-tree']],
            ],
            'digit-dp' => [
                ['id' => '1036C', 'title' => 'Classy Numbers', 'rating' => 1900],
            ],
            'game-theory' => [
                ['id' => '1194D', 'title' => '1-2-K Game', 'rating' => 1700],
            ],
            'meet-in-the-middle' => [
                ['id' => '888E', 'title' => 'Maximum Subsequence', 'rating' => 1800],
                ['id' => '1006F', 'title' => 'Xor-Paths', 'rating' => 2100, 'also' => ['bit-manipulation']],
            ],
            'probability-expected-value' => [
                ['id' => '518D', 'title' => 'Ilya and Escalator', 'rating' => 1700],
                ['id' => '148D', 'title' => 'Bag of mice', 'rating' => 1800],
            ],
            'lazy-segment-tree' => [
                ['id' => '242E', 'title' => 'XOR on Segment', 'rating' => 2000],
                ['id' => '52C', 'title' => 'Circular RMQ', 'rating' => 2200],
                ['id' => '558E', 'title' => 'A Simple Task', 'rating' => 2300],
            ],
            '2-sat' => [
                ['id' => '228E', 'title' => 'The Road to Berland is Paved With Good Intentions', 'rating' => 1900],
                ['id' => '776D', 'title' => 'The Door Problem', 'rating' => 2000],
                ['id' => '27D', 'title' => 'Ring Road 2', 'rating' => 2200],
                ['id' => '1215F', 'title' => 'Radio Stations', 'rating' => 2700],
            ],
            'max-flow-matching' => [
                ['id' => '498C', 'title' => 'Array and Operations', 'rating' => 2100],
                ['id' => '1139E', 'title' => 'Maximize Mex', 'rating' => 2400],
            ],
            'min-cost-flow' => [
                ['id' => '237E', 'title' => 'Build String', 'rating' => 2000],
                ['id' => '863F', 'title' => 'Almost Permutation', 'rating' => 2200],
                ['id' => '277E', 'title' => 'Binary Tree on Plane', 'rating' => 2400],
            ],
            'matrix-exponentiation' => [
                ['id' => '185A', 'title' => 'Plant', 'rating' => 1300],
                ['id' => '1117D', 'title' => 'Magic Gems', 'rating' => 2100],
            ],
            'sqrt-decomposition' => [
                ['id' => '797E', 'title' => 'Array Queries', 'rating' => 2000],
                ['id' => '1207F', 'title' => 'Remainder Problem', 'rating' => 2100],
                ['id' => '103D', 'title' => 'Time to Raid Cowavans', 'rating' => 2100],
                ['id' => '785E', 'title' => 'Anton and Permutation', 'rating' => 2200],
                ['id' => '13E', 'title' => 'Holes', 'rating' => 2700],
                ['id' => '455D', 'title' => 'Serega and Fun', 'rating' => 2700],
            ],
            'mos-algorithm' => [
                ['id' => '220B', 'title' => 'Little Elephant and Array', 'rating' => 1800],
                ['id' => '86D', 'title' => 'Powerful array', 'rating' => 2200],
                ['id' => '617E', 'title' => 'XOR and Favorite Number', 'rating' => 2200],
                ['id' => '877F', 'title' => 'Ann and Books', 'rating' => 2300],
            ],
            'computational-geometry' => [
                ['id' => '166B', 'title' => 'Polygons', 'rating' => 2100],
            ],
            'eulerian-path' => [
                ['id' => '508D', 'title' => 'Tanya and Password', 'rating' => 2500],
            ],
            'heavy-light-decomposition' => [
                ['id' => '343D', 'title' => 'Water Tree', 'rating' => 2100, 'also' => ['euler-tour']],
                ['id' => '593D', 'title' => 'Happy Tree Party', 'rating' => 2400],
                ['id' => '1174F', 'title' => 'Ehab and the Big Finale', 'rating' => 2400, 'also' => ['centroid-decomposition']],
            ],
            'centroid-decomposition' => [
                ['id' => '161D', 'title' => 'Distance in Tree', 'rating' => 1800, 'also' => ['tree-dp']],
                ['id' => '321C', 'title' => 'Ciel the Commander', 'rating' => 2100],
                ['id' => '342E', 'title' => 'Xenia and Tree', 'rating' => 2400],
            ],
            'small-to-large-merging' => [
                ['id' => '208E', 'title' => 'Blood Cousins', 'rating' => 2100, 'also' => ['binary-lifting-lca']],
                ['id' => '570D', 'title' => 'Tree Requests', 'rating' => 2200],
                ['id' => '600E', 'title' => 'Lomsat gelral', 'rating' => 2300],
                ['id' => '1009F', 'title' => 'Dominant Indices', 'rating' => 2300],
                ['id' => '246E', 'title' => 'Blood Cousins Return', 'rating' => 2400],
            ],
            'convex-hull-trick' => [
                ['id' => '319C', 'title' => 'Kalila and Dimna in the Logging Industry', 'rating' => 2100],
                ['id' => '1083E', 'title' => 'The Fair Nut and Rectangles', 'rating' => 2400],
                ['id' => '631E', 'title' => 'Product Sum', 'rating' => 2600],
            ],
            'sos-dp' => [
                ['id' => '165E', 'title' => 'Compatible Numbers', 'rating' => 2200],
                ['id' => '449D', 'title' => 'Jzzhu and Numbers', 'rating' => 2400, 'also' => ['combinatorics']],
                ['id' => '1208F', 'title' => 'Bits And Pieces', 'rating' => 2600],
                ['id' => '383E', 'title' => 'Vowels', 'rating' => 2700],
            ],
            'fft-ntt' => [
                ['id' => '993E', 'title' => 'Nikita and Order Statistics', 'rating' => 2300],
                ['id' => '528D', 'title' => 'Fuzzy Search', 'rating' => 2500],
            ],
            'suffix-array-automaton' => [
                ['id' => '123D', 'title' => 'String', 'rating' => 2300],
            ],
            'aho-corasick' => [
                ['id' => '1202E', 'title' => 'You Are Given Some Strings...', 'rating' => 2400],
                ['id' => '963D', 'title' => 'Frequency of String', 'rating' => 2500],
                ['id' => '163E', 'title' => 'e-Government', 'rating' => 2800],
            ],
            'manacher' => [
                ['id' => '1326D2', 'title' => 'Prefix-Suffix Palindrome (Hard version)', 'rating' => 1800, 'also' => ['kmp-z-function']],
                ['id' => '7D', 'title' => 'Palindrome Degree', 'rating' => 2200, 'also' => ['string-hashing']],
                ['id' => '17E', 'title' => 'Palisection', 'rating' => 2900],
            ],
        ];
    }

    /**
     * A rating up to 1200 is easy, up to 1700 medium, and anything above hard.
     *
     * @param  array{id: string, title: string, rating: int, also?: list<string>}  $problem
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
