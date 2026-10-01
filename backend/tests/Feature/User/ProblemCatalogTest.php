<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Catalog index
|--------------------------------------------------------------------------
*/

it('filters the catalog by platform, alone or with the other filters', function (): void {
    $user = User::factory()->create();
    Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy']);
    Problem::factory()->create(['title' => 'To My Critics', 'slug' => 'to-my-critics', 'url' => 'https://codeforces.com/problemset/problem/1850/A', 'difficulty' => 'easy']);
    Problem::factory()->create(['title' => 'Maximum Median', 'slug' => 'maximum-median', 'url' => 'https://codeforces.com/problemset/problem/1201/C', 'difficulty' => 'medium']);
    Problem::factory()->create(['title' => 'Hello', 'slug' => 'hello', 'url' => 'https://open.kattis.com/problems/hello', 'difficulty' => 'easy']);
    $titles = fn (string $query): array => $this->actingAs($user)->getJson("/api/user/problems?{$query}")
        ->assertOk()
        ->json('data.*.problem_name');

    expect($titles('platform=codeforces'))->toBe(['Maximum Median', 'To My Critics'])
        ->and($titles('platform=other'))->toBe(['Hello'])
        ->and($titles('platform=codeforces&difficulty=easy'))->toBe(['To My Critics'])
        ->and($this->actingAs($user)->getJson('/api/user/problems?platform=codeforces')->json('links.first'))->toContain('platform=codeforces');
});

it('refuses a platform it does not know', function (): void {
    $this->actingAs(User::factory()->create())->getJson('/api/user/problems?platform=hackerrank')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['platform' => 'La plataforma debe ser leetcode, codeforces, atcoder, cses u other.']);
});

it('rejects unauthenticated access to a problem detail', function (): void {
    $problem = Problem::factory()->create();

    $this->getJson("/api/user/problems/{$problem->id}")->assertStatus(401);
});

it('shows a problem with its description, patterns and their prerequisites', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);

    $problem = Problem::factory()->create([
        'slug' => 'two-sum',
        'description' => 'Encuentra dos números que sumen el objetivo.',
    ]);
    $pattern->problems()->attach($problem);

    $this->actingAs($user)->getJson('/api/user/problems/two-sum')
        ->assertOk()
        ->assertJsonPath('data.id', $problem->id)
        ->assertJsonPath('data.description', 'Encuentra dos números que sumen el objetivo.')
        ->assertJsonPath('data.patterns.0.id', $pattern->id)
        ->assertJsonPath('data.patterns.0.prerequisites.0.id', $prereq->id);
});

it('404s a missing problem', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/problems/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

it('uses a numeric route key as an id even when another problem has that slug', function (): void {
    $user = User::factory()->create();
    $byId = Problem::factory()->create();
    Problem::factory()->create(['slug' => (string) $byId->id]);

    $this->actingAs($user)->getJson("/api/user/problems/{$byId->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $byId->id);
});

/*
|--------------------------------------------------------------------------
| Link lookup
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated link lookups', function (): void {
    $this->getJson('/api/user/problems/lookup?url=https://cses.fi/problemset/task/1640')->assertStatus(401);
});

it('recognizes a judge link outside the catalog and rebuilds it', function (): void {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/user/problems/lookup?'.http_build_query(['url' => 'https://codeforces.com/contest/1850/problem/a?locale=es']))
        ->assertOk()
        ->assertJsonPath('message', 'Link reconocido.')
        ->assertExactJson([
            'message' => 'Link reconocido.',
            'data' => [
                'platform' => 'codeforces',
                'external_id' => '1850A',
                'url' => 'https://codeforces.com/problemset/problem/1850/A',
                'suggested_name' => 'Codeforces 1850A',
                'problem' => null,
            ],
        ]);
});

it('returns the catalog problem, with its patterns, when the link is already in the catalog', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create(['platform' => 'leetcode', 'external_id' => 'two-sum']);
    $pattern->problems()->attach($problem);

    $this->actingAs(User::factory()->create())
        ->getJson('/api/user/problems/lookup?'.http_build_query(['url' => 'https://leetcode.com/problems/two-sum/description/']))
        ->assertOk()
        ->assertJsonPath('data.suggested_name', 'Two Sum')
        ->assertJsonPath('data.problem.id', $problem->id)
        ->assertJsonPath('data.problem.patterns.0.id', $pattern->id);
});

it('finds a catalog problem saved with only its link from another spelling of that link', function (): void {
    $problem = Problem::factory()->create(['url' => 'https://leetcode.com/problems/two-sum/']);

    $this->actingAs(User::factory()->create())
        ->getJson('/api/user/problems/lookup?'.http_build_query(['url' => 'https://www.leetcode.com/problems/Two-Sum/description/']))
        ->assertOk()
        ->assertJsonPath('data.problem.id', $problem->id)
        ->assertJsonPath('data.problem.platform', 'leetcode');
});

it('refuses a link it does not recognize', function (string $url, string $message): void {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/user/problems/lookup?'.http_build_query(['url' => $url]))
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors(['url' => $message]);
})->with([
    'missing' => ['', 'Pega el link del problema.'],
    'another site' => ['https://www.hackerrank.com/challenges/two-sum/problem', 'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
    'look-alike host' => ['https://leetcode.com.evil.io/problems/two-sum/', 'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
]);
