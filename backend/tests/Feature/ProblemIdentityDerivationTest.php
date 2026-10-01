<?php

use App\Models\Problem;
use App\Services\Catalog\ProblemPlatform;
use Illuminate\Support\Facades\DB;

it('derives the judge identity from the link a problem is saved with', function (?string $url, ?ProblemPlatform $platform, ?string $externalId, ?string $storedUrl): void {
    $problem = Problem::factory()->create(['url' => $url]);

    $problem = $problem->fresh();
    expect($problem->platform)->toBe($platform)
        ->and($problem->external_id)->toBe($externalId)
        ->and($problem->url)->toBe($storedUrl);
})->with([
    'judge link, stored rebuilt' => ['https://codeforces.com/contest/1850/problem/a?locale=es', ProblemPlatform::Codeforces, '1850A', 'https://codeforces.com/problemset/problem/1850/A'],
    'another site, kept as written' => ['https://open.kattis.com/problems/hello', ProblemPlatform::Other, null, 'https://open.kattis.com/problems/hello'],
    'no link' => [null, null, null, null],
]);

it('re-derives the identity when the link changes', function (): void {
    $problem = Problem::factory()->create(['url' => 'https://leetcode.com/problems/two-sum/']);

    $problem->update(['url' => 'https://cses.fi/problemset/task/1640/']);

    $problem = $problem->fresh();
    expect($problem->platform)->toBe(ProblemPlatform::Cses)
        ->and($problem->external_id)->toBe('1640')
        ->and($problem->url)->toBe('https://cses.fi/problemset/task/1640');
});

it('clears the identity when the link is removed', function (): void {
    $problem = Problem::factory()->create(['url' => 'https://leetcode.com/problems/two-sum/']);

    $problem->update(['url' => null]);

    $problem = $problem->fresh();
    expect($problem->platform)->toBeNull()
        ->and($problem->external_id)->toBeNull();
});

it('keeps a platform set explicitly in the same save over the one the link gives', function (): void {
    $problem = Problem::factory()->create([
        'url' => 'https://leetcode.com/problems/two-sum/description/',
        'platform' => ProblemPlatform::Other,
    ]);

    $problem = $problem->fresh();
    expect($problem->platform)->toBe(ProblemPlatform::Other)
        ->and($problem->external_id)->toBeNull()
        ->and($problem->url)->toBe('https://leetcode.com/problems/two-sum/description/');
});

it('leaves the identity alone when only the title changes', function (): void {
    $id = DB::table('problems')->insertGetId([
        'title' => 'Two Sum',
        'slug' => 'two-sum',
        'url' => 'https://leetcode.com/problems/two-sum/description/',
    ]);

    Problem::findOrFail($id)->update(['title' => 'Two Sum II']);

    $this->assertDatabaseHas('problems', [
        'id' => $id,
        'slug' => 'two-sum-ii',
        'url' => 'https://leetcode.com/problems/two-sum/description/',
        'platform' => null,
        'external_id' => null,
    ]);
});
