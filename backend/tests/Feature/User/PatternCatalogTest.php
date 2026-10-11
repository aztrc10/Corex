<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

/*
|--------------------------------------------------------------------------
| Listing
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to the pattern list', function (): void {
    $this->getJson('/api/user/patterns')->assertStatus(401);
});

it('lists patterns with their recommended problems and the user state', function (): void {
    $pattern = Pattern::factory()->tier(1)->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    $this->actingAs($this->user)->getJson('/api/user/patterns')
        ->assertOk()
        ->assertJsonPath('data.0.id', $pattern->id)
        ->assertJsonPath('data.0.problems.0.id', $problem->id)
        ->assertJsonPath('data.0.state.state', 'review');
});

it('filters the pattern list by tier', function (): void {
    Pattern::factory()->tier(1)->create();
    Pattern::factory()->tier(4)->create();

    $this->actingAs($this->user)->getJson('/api/user/patterns?tier=4')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tier', 4);
});

it('lists the patterns of a goal, the shared ones and any the user already practised', function (): void {
    $linkedList = Pattern::factory()->tier(1)->interviewOnly()->create();
    $sorting = Pattern::factory()->tier(1)->create();
    $segmentTree = Pattern::factory()->tier(4)->competitiveOnly()->create();
    $fenwick = Pattern::factory()->tier(4)->competitiveOnly()->create();
    PatternState::factory()->create(['user_id' => $this->user->id, 'pattern_id' => $fenwick->id]);

    $ids = $this->actingAs($this->user)->getJson('/api/user/patterns?track=interview')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toEqualCanonicalizing([$linkedList->id, $sorting->id, $fenwick->id])
        ->not->toContain($segmentTree->id);
});

it('summarizes the catalog of the goal asked for', function (): void {
    Pattern::factory()->interviewOnly()->create();
    $sorting = Pattern::factory()->create();
    Pattern::factory()->competitiveOnly()->create();
    PatternState::factory()->create(['user_id' => $this->user->id, 'pattern_id' => $sorting->id]);

    $this->actingAs($this->user)->getJson('/api/user/patterns?track=interview')
        ->assertOk()
        ->assertJsonPath('meta.summary.total', 2)
        ->assertJsonPath('meta.summary.started', 1)
        ->assertJsonPath('meta.summary.unpracticed', 1);
});

it('stops a goal at its target tier, still listing the patterns above it the user practised', function (): void {
    $greedy = Pattern::factory()->tier(2)->create();
    $dijkstra = Pattern::factory()->tier(3)->competitiveOnly()->create();
    $segmentTree = Pattern::factory()->tier(4)->competitiveOnly()->create();
    $flow = Pattern::factory()->tier(5)->competitiveOnly()->create();
    PatternState::factory()->create(['user_id' => $this->user->id, 'pattern_id' => $flow->id]);

    $response = $this->actingAs($this->user)->getJson('/api/user/patterns?track=competitive&max_tier=3')->assertOk();

    expect($response->json('data.*.id'))->toEqualCanonicalizing([$greedy->id, $dijkstra->id, $flow->id])
        ->not->toContain($segmentTree->id)
        ->and($response->json('meta.summary.total'))->toBe(3);
});

it('rejects a max tier outside 1 to 5 with 422', function (): void {
    $this->actingAs($this->user)->getJson('/api/user/patterns?track=competitive&max_tier=6')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['max_tier' => 'El tier máximo debe ser un número del 1 al 5.']);
});

it('rejects a track other than interview or competitive with 422', function (): void {
    $this->actingAs($this->user)->getJson('/api/user/patterns?track=both')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['track' => 'El track debe ser interview o competitive.']);
});

/*
|--------------------------------------------------------------------------
| Catalog detail
|--------------------------------------------------------------------------
*/

it('shows a pattern catalog detail with prerequisites and problems', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'two-pointers']);
    $prereq = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);
    $pattern->problems()->attach($problem);

    // Resolves by slug too.
    $this->actingAs($this->user)->getJson('/api/user/patterns/two-pointers')
        ->assertOk()
        ->assertJsonPath('data.id', $pattern->id)
        ->assertJsonPath('data.prerequisites.0.id', $prereq->id)
        ->assertJsonPath('data.problems.0.id', $problem->id);

    $this->actingAs($this->user)->getJson('/api/user/patterns/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

it('uses a numeric route key as an id even when another pattern has that slug', function (): void {
    $byId = Pattern::factory()->create();
    Pattern::factory()->create(['slug' => (string) $byId->id]);

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$byId->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $byId->id);
});

/*
|--------------------------------------------------------------------------
| Progress detail
|--------------------------------------------------------------------------
*/

it('returns the user FSRS state for a practiced pattern', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 12.4,
    ]);

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.pattern.id', $pattern->id)
        ->assertJsonPath('data.state.state', 'review');
});

it('returns a null state for a pattern the user never practiced', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.pattern.id', $pattern->id)
        ->assertJsonPath('data.state', null);

    $this->actingAs($this->user)->getJson('/api/user/patterns/999999/progress')->assertStatus(404);
});

it('does not leak another user state in progress', function (): void {
    $pattern = Pattern::factory()->create();
    $other = User::factory()->create();
    PatternState::factory()->create([
        'user_id' => $other->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.state', null); // the current user has no state
});

/*
|--------------------------------------------------------------------------
| Review filters, order and summary
|--------------------------------------------------------------------------
*/

it('exposes the current retention and strength of the user state on the list', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 10.0,
        // Reviewed exactly `stability` days ago, so retention sits at ~90%.
        'last_review' => now()->subDays(10),
        'next_review_due' => now()->addDay(),
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/user/patterns')
        ->assertOk()
        ->assertJsonPath('data.0.state.strength', 'growing');

    expect($response->json('data.0.state.retention'))->toEqualWithDelta(0.9, 0.01);
});

it('filters the pattern list by review situation', function (string $review, string $expected): void {
    $overdue = Pattern::factory()->create(['name' => 'Overdue pattern']);
    $week = Pattern::factory()->create(['name' => 'Week pattern']);
    $later = Pattern::factory()->create(['name' => 'Later pattern']);
    Pattern::factory()->create(['name' => 'Unpracticed pattern']);

    foreach ([[$overdue, now()->subDay()], [$week, now()->addDays(3)], [$later, now()->addDays(30)]] as [$pattern, $due]) {
        PatternState::factory()->reviewed()->create([
            'user_id' => $this->user->id,
            'pattern_id' => $pattern->id,
            'next_review_due' => $due,
        ]);
    }

    $this->actingAs($this->user)->getJson("/api/user/patterns?review={$review}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pattern_name', $expected);
})->with([
    'overdue' => ['overdue', 'Overdue pattern'],
    'week' => ['week', 'Week pattern'],
    'unpracticed' => ['unpracticed', 'Unpracticed pattern'],
]);

it('orders the pattern list by next review, leaving unpracticed patterns last', function (): void {
    $unpracticed = Pattern::factory()->tier(1)->create();
    $later = Pattern::factory()->tier(1)->create();
    $soonest = Pattern::factory()->tier(3)->create();

    foreach ([[$later, now()->addDays(10)], [$soonest, now()->subDay()]] as [$pattern, $due]) {
        PatternState::factory()->reviewed()->create([
            'user_id' => $this->user->id,
            'pattern_id' => $pattern->id,
            'next_review_due' => $due,
        ]);
    }

    $response = $this->actingAs($this->user)->getJson('/api/user/patterns?order=next_review')->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())
        ->toBe([$soonest->id, $later->id, $unpracticed->id]);
});

it('summarizes the whole catalog regardless of the list filters', function (): void {
    [$overdue, $week, $tomorrow] = Pattern::factory()->count(3)->tier(1)->create();
    Pattern::factory()->tier(2)->create();

    foreach ([[$overdue, now()->subDays(2)], [$week, now()->addDays(5)], [$tomorrow, now()->timezone(config('app.display_timezone'))->addDay()->setTime(12, 0)]] as [$pattern, $due]) {
        PatternState::factory()->create([
            'user_id' => $this->user->id,
            'pattern_id' => $pattern->id,
            'state' => 'review',
            'stability' => 10.0,
            'last_review' => now()->subDays(10),
            'next_review_due' => $due,
        ]);
    }

    $response = $this->actingAs($this->user)->getJson('/api/user/patterns?tier=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.summary.total', 4)
        ->assertJsonPath('meta.summary.started', 3)
        ->assertJsonPath('meta.summary.unpracticed', 1)
        ->assertJsonPath('meta.summary.overdue', 1)
        ->assertJsonPath('meta.summary.due_this_week', 2)
        ->assertJsonPath('meta.summary.due_tomorrow', 1);

    expect($response->json('meta.summary.oldest_overdue_due'))->not->toBeNull()
        ->and($response->json('meta.summary.average_retention'))->toEqualWithDelta(0.9, 0.01);
});

it('rejects an invalid review filter or order', function (string $query, string $field): void {
    $this->actingAs($this->user)->getJson("/api/user/patterns?{$query}")
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors([$field]);
})->with([
    'review' => ['review=soon', 'review'],
    'order' => ['order=random', 'order'],
    'page size too small' => ['per_page=0', 'per_page'],
    'page size too large' => ['per_page=101', 'per_page'],
]);

it('returns as many patterns per page as asked, so a client can load the whole catalog at once', function (): void {
    Pattern::factory()->count(25)->create();

    $this->actingAs($this->user)->getJson('/api/user/patterns')
        ->assertOk()->assertJsonCount(20, 'data');

    $this->actingAs($this->user)->getJson('/api/user/patterns?per_page=100')
        ->assertOk()
        ->assertJsonCount(25, 'data')
        ->assertJsonPath('meta.per_page', 100)
        ->assertJsonPath('meta.last_page', 1);
});

/*
|--------------------------------------------------------------------------
| Progress analytics
|--------------------------------------------------------------------------
*/

it('returns the forgetting curve, the weekly projection and the strength levels', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 12.0,
        'last_review' => now()->subDays(8),
        'next_review_due' => now()->addDays(4),
    ]);

    $response = $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->slug}/progress")
        ->assertOk()
        ->assertJsonPath('data.curve.desired_retention', 0.9)
        ->assertJsonCount(24, 'data.curve.points')
        ->assertJsonPath('data.projection.days', 7)
        ->assertJsonPath('data.strength_levels.fragile_below', 7)
        ->assertJsonPath('data.strength_levels.solid_from', 21)
        ->assertJsonPath('data.state.strength', 'growing');

    $points = $response->json('data.curve.points');
    $span = now()->parse($points[0]['at'])->diffInDays(now()->parse(end($points)['at']));

    expect($points[0]['retention'])->toEqualWithDelta(1.0, 0.001)
        ->and($span)->toEqualWithDelta(24, 0.01)
        ->and($response->json('data.projection.retention'))->toBeLessThan($response->json('data.state.retention'));
});

it('summarizes the attempts of the user on the pattern', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->reviewed()->create(['user_id' => $this->user->id, 'pattern_id' => $pattern->id]);

    $attempts = [['solved', 10], ['failed', 6], ['hinted', 4], ['easy_solved', 2], ['solved', 1]];
    foreach ($attempts as [$result, $daysAgo]) {
        Report::factory()->result($result)->create([
            'user_id' => $this->user->id,
            'pattern_id' => $pattern->id,
            'created_at' => now()->subDays($daysAgo),
        ]);
    }
    Report::factory()->result('failed')->create(['pattern_id' => $pattern->id, 'created_at' => now()]);

    $response = $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.attempts.total', 5)
        ->assertJsonPath('data.attempts.by_result', ['easy_solved' => 1, 'solved' => 2, 'hinted' => 1, 'failed' => 1])
        ->assertJsonPath('data.attempts.streak_without_failures', 3);

    expect(now()->parse($response->json('data.attempts.first_at'))->isSameDay(now()->subDays(10)))->toBeTrue()
        ->and(now()->parse($response->json('data.attempts.last_at'))->isSameDay(now()->subDay()))->toBeTrue()
        ->and(now()->parse($response->json('data.attempts.last_failed_at'))->isSameDay(now()->subDays(6)))->toBeTrue();
});

it('returns empty analytics for a pattern the user never practiced', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.curve', null)
        ->assertJsonPath('data.projection', null)
        ->assertJsonPath('data.attempts.total', 0)
        ->assertJsonPath('data.attempts.first_at', null)
        ->assertJsonPath('data.attempts.streak_without_failures', 0);
});
