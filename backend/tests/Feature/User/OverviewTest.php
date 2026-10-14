<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;

it('rejects unauthenticated access to the overview', function (): void {
    $this->getJson('/api/user/overview')->assertStatus(401);
});

it('returns zeroed metrics and no last pattern for a fresh user', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.metrics.total_reports', 0)
        ->assertJsonPath('data.metrics.reports_last_7_days', 0)
        ->assertJsonPath('data.metrics.solved_without_hint', 0)
        ->assertJsonPath('data.metrics.average_review_duration_ms', null)
        ->assertJsonPath('data.reviews', ['pending' => 0, 'overdue' => 0, 'due_this_week' => 0])
        ->assertJsonPath('data.result_breakdown', ['easy_solved' => 0, 'solved' => 0, 'hinted' => 0, 'failed' => 0])
        ->assertJsonCount(14, 'data.activity')
        ->assertJsonPath('data.activity.13.count', 0)
        ->assertJsonPath('data.review_queue', [])
        ->assertJsonPath('data.last_practiced', null)
        ->assertJsonPath('data.last_report', null);
});

it('summarizes the user metrics and their last practiced pattern', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    // An overdue state that is fragile.
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.0,
        'next_review_due' => now()->subDay(),
    ]);
    Report::factory()->create([
        'user_id' => $user->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ]);

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.metrics.total_reports', 1)
        ->assertJsonPath('data.strength_breakdown.fragile', 1)
        ->assertJsonPath('data.last_practiced.pattern.id', $pattern->id)
        ->assertJsonPath('data.last_practiced.state.state', 'review');
});

it('breaks patterns down by strength from their stability', function (): void {
    $user = User::factory()->create();
    $states = [
        ['review', 0.21],  // a first failed attempt
        ['review', 2.31],  // a first solved attempt
        ['learning', 10.0], // saved in a minute step by an older version
        ['review', 4.0],
        ['review', 10.0],
        ['review', 30.0],
        ['review', 400.0],
    ];
    foreach ($states as [$state, $stability]) {
        PatternState::factory()->reviewed()->create([
            'user_id' => $user->id,
            'state' => $state,
            'step' => $state === 'review' ? null : 0,
            'stability' => $stability,
        ]);
    }

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.strength_breakdown', ['building' => 3, 'fragile' => 1, 'growing' => 1, 'solid' => 2]);
});

it('breaks reports down by result and counts those solved without a hint', function (): void {
    $user = User::factory()->create();
    foreach (['easy_solved', 'solved', 'hinted', 'failed', 'failed'] as $result) {
        Report::factory()->result($result)->create(['user_id' => $user->id]);
    }

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.result_breakdown', ['easy_solved' => 1, 'solved' => 1, 'hinted' => 1, 'failed' => 2])
        ->assertJsonPath('data.metrics.total_reports', 5)
        ->assertJsonPath('data.metrics.solved_without_hint', 2);
});

it('averages review duration over the last 30 days, skipping older and missing durations', function (): void {
    $user = User::factory()->create();
    Report::factory()->create(['user_id' => $user->id, 'review_duration' => 60000]);
    Report::factory()->create(['user_id' => $user->id, 'review_duration' => 120000]);
    Report::factory()->create(['user_id' => $user->id, 'review_duration' => null]);
    Report::factory()->create(['user_id' => $user->id, 'review_duration' => 999999, 'created_at' => now()->subDays(40)]);

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.metrics.average_review_duration_ms', 90000)
        ->assertJsonPath('data.metrics.reports_last_7_days', 3);
});

it('counts daily activity for the last 14 days, oldest first', function (): void {
    $user = User::factory()->create();
    Report::factory()->create(['user_id' => $user->id, 'created_at' => now()]);
    Report::factory()->count(2)->create(['user_id' => $user->id, 'created_at' => now()->subDay()]);
    Report::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDays(20)]);

    $response = $this->actingAs($user)->getJson('/api/user/overview')->assertOk();

    expect(collect($response->json('data.activity'))->sum('count'))->toBe(3)
        ->and($response->json('data.activity.13.count'))->toBe(1)
        ->and($response->json('data.activity.12.count'))->toBe(2);
});

it('orders the review queue by due date with the current retention', function (): void {
    $user = User::factory()->create();
    $overdue = Pattern::factory()->create();
    $upcoming = Pattern::factory()->create();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $upcoming->id,
        'state' => 'review',
        'step' => null,
        'stability' => 20.0,
        'last_review' => now(),
        'next_review_due' => now()->addDays(5),
    ]);
    // Reviewed exactly `stability` days ago, so its retention sits at ~90%.
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $overdue->id,
        'state' => 'review',
        'step' => null,
        'stability' => 10.0,
        'last_review' => now()->subDays(10),
        'next_review_due' => now()->subDay(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.review_queue.0.pattern.id', $overdue->id)
        ->assertJsonPath('data.review_queue.1.pattern.id', $upcoming->id)
        ->assertJsonPath('data.reviews', ['pending' => 1, 'overdue' => 1, 'due_this_week' => 2]);

    expect($response->json('data.review_queue.0.retention'))->toEqualWithDelta(0.9, 0.01);
});

it('exposes the last report with its problem, attempt count and retention curve', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'step' => null,
        'stability' => 10.0,
        'last_review' => now()->subDays(2),
        'next_review_due' => now()->addDays(8),
    ]);
    Report::factory()->create(['user_id' => $user->id, 'pattern_id' => $pattern->id, 'created_at' => now()->subDays(3)]);
    Report::factory()->create(['user_id' => $user->id, 'pattern_id' => $pattern->id, 'problem_id' => $problem->id]);

    $response = $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.last_report.problem.problem_name', 'Two Sum')
        ->assertJsonPath('data.last_practiced.attempts', 2)
        ->assertJsonPath('data.last_practiced.strength', 'growing')
        ->assertJsonPath('data.last_practiced.curve.desired_retention', 0.9)
        ->assertJsonCount(16, 'data.last_practiced.curve.points');

    expect($response->json('data.last_practiced.curve.points.0.retention'))->toEqual(1)
        ->and($response->json('data.last_practiced.retention'))->toBeLessThan(1.0);
});

it('shows the last report even when its problem is outside the catalog', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    Report::factory()->custom('Ejercicio 3 del libro')->create(['user_id' => $user->id, 'pattern_id' => $pattern->id]);

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.last_report.problem.problem_name', 'Ejercicio 3 del libro')
        ->assertJsonPath('data.last_report.problem.source', 'custom')
        ->assertJsonPath('data.last_report.problem.url', null)
        ->assertJsonPath('data.last_practiced.attempts', 1);
});

/*
|--------------------------------------------------------------------------
| Rating reminder
|--------------------------------------------------------------------------
*/

/**
 * A competitive user with these typed ratings, who last saved their profile at the given moment.
 *
 * @param  array<string, int>  $ratings
 */
function ratedCompetitor(array $ratings, ?string $checkedAt = '2026-10-01T00:00:00+00:00', string $goal = 'competitive'): User
{
    return User::factory()->state(['practice' => array_filter([
        'goal' => $goal,
        'level' => 'intermediate',
        'platforms' => ['codeforces', 'atcoder'],
        'ratings' => $ratings,
        'known_pattern_ids' => [],
        'ratings_checked_at' => $checkedAt,
    ], fn ($value) => $value !== null)])->create();
}

/**
 * A catalog problem of the judge, rated as given.
 */
function ratedProblem(string $judge, int $rating): Problem
{
    static $next = 1;
    $id = $next++;

    return Problem::factory()->create([
        'url' => $judge === 'codeforces'
            ? "https://codeforces.com/problemset/problem/{$id}/A"
            : "https://atcoder.jp/contests/abc{$id}/tasks/abc{$id}_a",
        'rating' => $rating,
    ]);
}

function solve(User $user, Problem $problem, string $result = 'solved', string $at = '2026-10-05 12:00:00'): void
{
    Report::factory()->result($result)->create(['user_id' => $user->id, 'problem_id' => $problem->id, 'created_at' => $at]);
}

it('reminds a competitor to check their rating once they solved 3 distinct problems 200 above it', function (): void {
    $user = ratedCompetitor(['codeforces' => 1400]);
    $hard = ratedProblem('codeforces', 1700);
    solve($user, $hard);
    solve($user, $hard, 'easy_solved');
    solve($user, ratedProblem('codeforces', 1600));
    solve($user, ratedProblem('codeforces', 1650), 'easy_solved');
    solve($user, ratedProblem('codeforces', 1599));
    solve($user, ratedProblem('codeforces', 1900), 'hinted');
    solve($user, ratedProblem('codeforces', 2000), 'solved', '2026-09-30 12:00:00');

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.rating_check', [['platform' => 'codeforces', 'rating' => 1400, 'above' => 1600, 'solved_above' => 3]]);
});

it('counts a problem outside the catalog by the rating its reporter gave, judge by judge', function (): void {
    $user = ratedCompetitor(['codeforces' => 1400, 'atcoder' => 800]);
    foreach ([1100, 1200, 1300] as $rating) {
        Report::factory()->external(ExternalProblem::factory()->create(['platform' => 'atcoder', 'external_id' => "arc{$rating}/arc{$rating}_a"]))
            ->result('solved')
            ->create(['user_id' => $user->id, 'problem_rating' => $rating, 'created_at' => '2026-10-05 12:00:00']);
    }
    solve($user, ratedProblem('codeforces', 1700));

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.rating_check', [['platform' => 'atcoder', 'rating' => 800, 'above' => 1000, 'solved_above' => 3]]);
});

it('reminds no one outside the competitive goal or without a rating', function (User $user): void {
    foreach ([1700, 1800, 1900] as $rating) {
        solve($user, ratedProblem('codeforces', $rating));
    }

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.rating_check', []);
})->with([
    'improving their logic' => fn (): User => ratedCompetitor(['codeforces' => 1400], goal: 'general'),
    'no rating typed' => fn (): User => ratedCompetitor([]),
]);
