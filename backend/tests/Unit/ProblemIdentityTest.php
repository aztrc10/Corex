<?php

use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;

it('reduces every way of writing a judge link to one identity and one rebuilt link', function (string $url, string $platform, string $externalId, string $canonical, string $label): void {
    $identity = ProblemIdentity::fromUrl($url);

    expect($identity)->not->toBeNull()
        ->and($identity->platform)->toBe(ProblemPlatform::from($platform))
        ->and($identity->externalId)->toBe($externalId)
        ->and($identity->url())->toBe($canonical)
        ->and($identity->label())->toBe($label);
})->with([
    'leetcode' => ['https://leetcode.com/problems/two-sum/', 'leetcode', 'two-sum', 'https://leetcode.com/problems/two-sum/', 'Two Sum'],
    'leetcode subpage and query' => ['https://leetcode.com/problems/two-sum/description/?envType=study-plan-v2', 'leetcode', 'two-sum', 'https://leetcode.com/problems/two-sum/', 'Two Sum'],
    'leetcode www, uppercase and no scheme' => ['www.leetcode.com/problems/Two-Sum', 'leetcode', 'two-sum', 'https://leetcode.com/problems/two-sum/', 'Two Sum'],
    'codeforces problemset' => ['https://codeforces.com/problemset/problem/1850/A', 'codeforces', '1850A', 'https://codeforces.com/problemset/problem/1850/A', 'Codeforces 1850A'],
    'codeforces contest, lowercase index' => ['https://codeforces.com/contest/1850/problem/a?locale=es', 'codeforces', '1850A', 'https://codeforces.com/problemset/problem/1850/A', 'Codeforces 1850A'],
    'codeforces mirror, sub-index' => ['http://m2.codeforces.com/contest/1850/problem/B1#statement', 'codeforces', '1850B1', 'https://codeforces.com/problemset/problem/1850/B1', 'Codeforces 1850B1'],
    'atcoder' => ['https://atcoder.jp/contests/abc300/tasks/abc300_a?lang=en', 'atcoder', 'abc300/abc300_a', 'https://atcoder.jp/contests/abc300/tasks/abc300_a', 'AtCoder abc300_a'],
    'cses' => ['https://cses.fi/problemset/task/1640/', 'cses', '1640', 'https://cses.fi/problemset/task/1640', 'CSES 1640'],
]);

it('recognizes no link outside the judges, from look-alike hosts or with a smuggled destination', function (string $url): void {
    expect(ProblemIdentity::fromUrl($url))->toBeNull();
})->with([
    'another site' => ['https://www.hackerrank.com/challenges/two-sum/problem'],
    'look-alike subdomain' => ['https://codeforces.com.evil.io/problemset/problem/1850/A'],
    'credentials trick' => ['https://codeforces.com@evil.io/problemset/problem/1850/A'],
    'user and password' => ['https://user:secret@codeforces.com/problemset/problem/1850/A'],
    'custom port' => ['https://codeforces.com:8443/problemset/problem/1850/A'],
    'javascript scheme' => ['javascript:alert(1)//codeforces.com/problemset/problem/1850/A'],
    'data scheme' => ['data:text/html,https://leetcode.com/problems/two-sum/'],
    'codeforces gym' => ['https://codeforces.com/gym/100001/problem/A'],
    'codeforces without index' => ['https://codeforces.com/contest/1850'],
    'not a problem page' => ['https://leetcode.com/contest/weekly-contest-400/'],
    'cses problem list' => ['https://cses.fi/problemset/'],
    'empty' => [''],
]);

it('never identifies a problem on another site', function (): void {
    new ProblemIdentity(ProblemPlatform::Other, 'anything');
})->throws(InvalidArgumentException::class);
