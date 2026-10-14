<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\ProblemPlatform;
use App\Services\Fsrs\ReviewCooldown;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

/**
 * A pattern due `$hours` from now, with `$problems` problems linked to it.
 *
 * @return array{0: Pattern, 1: Collection<int, Problem>}
 */
function duePattern(User $user, float $hours, int $problems = 1): array
{
    $pattern = Pattern::factory()->create();

    PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => now()->addHours($hours),
    ]);

    $linked = Problem::factory()->count($problems)->create();
    $pattern->problems()->attach($linked->pluck('id'));

    return [$pattern, $linked];
}

/**
 * A due pattern with a given memory: its stability, how long ago it was reviewed and when it falls due.
 */
function patternWithMemory(User $user, ?float $stability, int $daysSinceReview, float $hoursUntilDue): Pattern
{
    [$pattern] = duePattern($user, $hoursUntilDue);
    $user->patternStates()->where('pattern_id', $pattern->id)->update([
        'stability' => $stability,
        'last_review' => now()->subDays($daysSinceReview),
        'next_review_due' => now()->addHours($hoursUntilDue),
    ]);

    return $pattern;
}

it('rejects unauthenticated access to the review queue', function (): void {
    $this->getJson('/api/user/review-queue')->assertStatus(401);
});

it('rejects an admin from the user review queue', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->getJson('/api/user/review-queue')->assertStatus(403);
});

it('returns due patterns least remembered first, before those that only fell due earlier', function (): void {
    // Stable and three days overdue, yet still remembered at ~90%.
    $stable = patternWithMemory($this->user, 60.0, 63, -72);
    // Fragile and only one day overdue, already down to ~85%.
    $fragile = patternWithMemory($this->user, 1.0, 2, -24);
    $dueSoon = patternWithMemory($this->user, 30.0, 30, 2);

    $response = $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.pattern.id', $fragile->id)
        ->assertJsonPath('data.items.0.is_overdue', true)
        ->assertJsonPath('data.items.1.pattern.id', $stable->id)
        ->assertJsonPath('data.items.1.is_overdue', true)
        ->assertJsonPath('data.items.2.pattern.id', $dueSoon->id)
        ->assertJsonPath('data.items.2.is_overdue', false);

    expect($response->json('data.items'))->toHaveCount(3);
    expect($response->json('data.horizon_hours'))->toBe(ReviewCooldown::HOURS);
});

it('offers a pattern failed moments ago, after the overdue ones', function (): void {
    $justFailed = patternWithMemory($this->user, 0.21, 0, 4);
    $overdue = patternWithMemory($this->user, 10.0, 12, -48);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.items.0.pattern.id', $overdue->id)
        ->assertJsonPath('data.items.1.pattern.id', $justFailed->id)
        ->assertJsonPath('data.items.1.is_overdue', false);
});

it('keeps patterns with the same recall in the order they were started', function (): void {
    $first = patternWithMemory($this->user, 5.0, 6, -24);
    $second = patternWithMemory($this->user, 5.0, 6, -24);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.pattern.id', $first->id)
        ->assertJsonPath('data.items.1.pattern.id', $second->id);
});

it('puts a pattern with no measured memory first', function (): void {
    $fading = patternWithMemory($this->user, 1.0, 5, -96);
    $unmeasured = patternWithMemory($this->user, null, 0, 1);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.pattern.id', $unmeasured->id)
        ->assertJsonPath('data.items.1.pattern.id', $fading->id);
});

it('excludes patterns scheduled beyond the cooldown horizon', function (): void {
    // Reporting these would be frozen by ReviewCooldown, so the queue must not offer them.
    duePattern($this->user, ReviewCooldown::HOURS + 1);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items', []);
});

it('offers a review only before the twelve-hour cooldown boundary', function (int $secondsUntilDue, int $count): void {
    $this->travelTo(Carbon::parse('2026-09-26T12:00:00Z'));
    $pattern = Pattern::factory()->create();
    PatternState::factory()->reviewed()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => now()->addSeconds($secondsUntilDue),
    ]);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonCount($count, 'data.items');
})->with([
    'one second before the boundary' => [43199, 1],
    'exactly at the boundary' => [43200, 0],
    'one second after the boundary' => [43201, 0],
]);

it('excludes patterns the user never practiced', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => null,
    ]);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items', []);
});

it('excludes another user reviews', function (): void {
    duePattern(User::factory()->create(), -2);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items', []);
});

it('suggests a problem the user has never attempted before one already attempted', function (): void {
    [$pattern, $problems] = duePattern($this->user, -1, 2);
    [$attempted, $untouched] = [$problems[0], $problems[1]];

    Report::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $attempted->id,
    ]);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $untouched->id)
        ->assertJsonPath('data.items.0.suggested_problem.last_attempted_at', null)
        ->assertJsonPath('data.items.0.suggested_problem.patterns.0.id', $pattern->id);
});

it('falls back to the least recently attempted problem once all were attempted', function (): void {
    [$pattern, $problems] = duePattern($this->user, -1, 2);
    [$stale, $recent] = [$problems[0], $problems[1]];

    Report::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $stale->id,
        'created_at' => now()->subDays(30),
    ]);
    Report::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $recent->id,
        'created_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $stale->id);

    expect($response->json('data.items.0.suggested_problem.last_attempted_at'))
        ->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/');
});

it('does not age a problem for a pattern it was not practiced under', function (): void {
    [$pattern, $problems] = duePattern($this->user, -1, 2);
    [$shared, $untouched] = [$problems[0], $problems[1]];

    // The same problem, practiced under a different pattern: it must still count as untouched here.
    $otherPattern = Pattern::factory()->create();
    $otherPattern->problems()->attach($shared->id);
    Report::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $otherPattern->id,
        'problem_id' => $shared->id,
    ]);

    $suggested = $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->json('data.items.0.suggested_problem.id');

    // Both are untouched under this pattern, so the tie-breaker picks the lower id.
    expect($suggested)->toBe(min($shared->id, $untouched->id));
});

it('names the judge of the suggested problem', function (): void {
    [, $problems] = duePattern($this->user, -1);
    $problems[0]->update(['url' => 'https://codeforces.com/problemset/problem/1850/A']);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.platform', 'codeforces');
});

it('suggests a problem from the judges the user practises on', function (): void {
    $user = User::factory()->practising('competitive', 'intermediate', ['codeforces'])->create();
    [$pattern] = duePattern($user, -1, 0);
    $leetCode = Problem::factory()->fromJudge(ProblemPlatform::LeetCode, 'two-sum')->difficulty('medium')->create();
    $codeforces = Problem::factory()->fromJudge(ProblemPlatform::Codeforces, '4C')->difficulty('medium')->rated(1300)->create();
    $pattern->problems()->attach([$leetCode->id, $codeforces->id]);

    $this->actingAs($user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $codeforces->id)
        ->assertJsonPath('data.items.0.suggested_problem.rating', 1300);
});

it('suggests the problem closest to the level of the user', function (): void {
    $user = User::factory()->practising('interview', 'advanced', ['leetcode'])->create();
    [$pattern] = duePattern($user, -1, 0);
    $easy = Problem::factory()->fromJudge(ProblemPlatform::LeetCode, 'two-sum')->difficulty('easy')->create();
    $hard = Problem::factory()->fromJudge(ProblemPlatform::LeetCode, 'median-of-two-sorted-arrays')->difficulty('hard')->create();
    $pattern->problems()->attach([$easy->id, $hard->id]);

    $this->actingAs($user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $hard->id);
});

it('measures the level against the rating of the user on a judge that rates its problems', function (): void {
    $user = User::factory()->practising('competitive', 'beginner', ['codeforces'], ['codeforces' => 1700])->create();
    [$pattern] = duePattern($user, -1, 0);
    $belowTheBand = Problem::factory()->fromJudge(ProblemPlatform::Codeforces, '4A')->difficulty('easy')->rated(800)->create();
    $inTheBand = Problem::factory()->fromJudge(ProblemPlatform::Codeforces, '61E')->difficulty('hard')->rated(1900)->create();
    $pattern->problems()->attach([$belowTheBand->id, $inTheBand->id]);

    $this->actingAs($user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $inTheBand->id);
});

it('offers a problem the user never tried before one from their judge they already tried', function (): void {
    $user = User::factory()->practising('competitive', 'intermediate', ['codeforces'])->create();
    [$pattern] = duePattern($user, -1, 0);
    $tried = Problem::factory()->fromJudge(ProblemPlatform::Codeforces, '4C')->difficulty('medium')->rated(1300)->create();
    $untried = Problem::factory()->fromJudge(ProblemPlatform::LeetCode, 'two-sum')->difficulty('medium')->create();
    $pattern->problems()->attach([$tried->id, $untried->id]);
    Report::factory()->create(['user_id' => $user->id, 'pattern_id' => $pattern->id, 'problem_id' => $tried->id]);

    $this->actingAs($user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.suggested_problem.id', $untried->id);
});

it('returns a null suggestion when the pattern has no problems', function (): void {
    [$pattern] = duePattern($this->user, -1, 0);

    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.items.0.pattern.id', $pattern->id)
        ->assertJsonPath('data.items.0.suggested_problem', null);
});

it('reports today in the display timezone', function (): void {
    $this->actingAs($this->user)->getJson('/api/user/review-queue')
        ->assertOk()
        ->assertJsonPath('data.today', now()->timezone(config('app.display_timezone'))->toDateString());
});
