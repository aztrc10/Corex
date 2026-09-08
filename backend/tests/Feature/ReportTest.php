<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * A canned FSRS microservice response (matches the /review contract).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function fsrsResponse(array $overrides = []): array
{
    return array_merge([
        'state' => 'review',
        'step' => null,
        'stability' => 12.4,
        'difficulty' => 6.7,
        'next_review_due' => '2026-09-18T10:00:00Z',
        'last_review' => '2026-09-06T10:00:00Z',
        'retrievability' => 1.0,
        'retrievability_before' => 0.87,
    ], $overrides);
}

/**
 * Create a user plus a pattern that actually contains the given problem.
 *
 * @return array{0: User, 1: Pattern, 2: Problem}
 */
function reportFixtures(): array
{
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    return [$user, $pattern, $problem];
}

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated reports', function (): void {
    $this->postJson('/api/reports', [])->assertStatus(401);
});

/*
|--------------------------------------------------------------------------
| Happy path
|--------------------------------------------------------------------------
*/

it('creates the first pattern state on a first report', function (): void {
    // A real first review has no prior memory, so the service reports it as null.
    Http::fake(['*/review' => Http::response(fsrsResponse(['retrievability_before' => null]))]);
    [$user, $pattern, $problem] = reportFixtures();

    $response = $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 45000,
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'pattern_id', 'state', 'next_review_due'],
            'meta' => ['schedule_advanced', 'strength', 'retention_on_arrival', 'next_review_due'],
        ])
        ->assertJsonPath('data.pattern_id', $pattern->id)
        ->assertJsonPath('data.state', 'review')
        ->assertJsonPath('meta.schedule_advanced', true)         // first review always counts
        ->assertJsonPath('meta.retention_on_arrival', null);     // no prior memory
    expect($response->json('message'))->toContain('Primer repaso');

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 45000,
    ]);
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    // First report sends no prior state to the service.
    Http::assertSent(fn ($request) => $request['state'] === null);
});

it('updates the existing pattern state and forwards it on a second report', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
    ]);

    $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.schedule_advanced', true)          // 4.9 -> 30.0, the schedule advanced
        ->assertJsonPath('meta.retention_on_arrival', 0.87);

    // The state was updated with the value the service returned...
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'stability' => 30.0,
    ]);
    // ...and there is still only one row for this (user, pattern): updateOrCreate, not a duplicate.
    expect(PatternState::where('user_id', $user->id)->where('pattern_id', $pattern->id)->count())->toBe(1);

    // The previous state must travel to the service (not null).
    Http::assertSent(fn ($request) => $request['state'] !== null && $request['state']['stability'] === 4.9);
});

it('reports that the schedule did not advance on a same-day repeat', function (): void {
    // The service returns the SAME stability as before (no growth), like an immediate re-review.
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 4.9]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
    ]);

    $response = $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201)->assertJsonPath('meta.schedule_advanced', false);

    expect($response->json('message'))->toContain('sigue siendo');
});

it('warns that a fragile pattern still needs prompt review even when it advanced', function (): void {
    // Stability grew (0.5 -> 0.66) but is still well below the "fragile" threshold.
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 0.66]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 0.5,
    ]);

    $response = $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.schedule_advanced', true)
        ->assertJsonPath('meta.strength', 'fragile');

    expect($response->json('message'))->toContain('todavía está frágil');
});

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

it('validates the report payload', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/reports', [])
        ->assertStatus(422)->assertJsonValidationErrors(['problem_id', 'pattern_id', 'result']);

    [$user2, $pattern, $problem] = reportFixtures();
    $this->actingAs($user2)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'cheated',
    ])->assertStatus(422)->assertJsonValidationErrors(['result']);
});

it('rejects a problem that does not belong to the pattern', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $unlinkedProblem = Problem::factory()->create(); // never attached to the pattern

    $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $unlinkedProblem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_id']);

    $this->assertDatabaseCount('reports', 0);
});

it('ignores a spoofed user_id and uses the token owner', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();
    $other = User::factory()->create();

    $this->actingAs($user)->postJson('/api/reports', [
        'user_id' => $other->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);

    $this->assertDatabaseHas('reports', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    $this->assertDatabaseMissing('reports', ['user_id' => $other->id]);
});

/*
|--------------------------------------------------------------------------
| FSRS service down
|--------------------------------------------------------------------------
*/

it('returns 503 and saves nothing when the FSRS service fails', function (): void {
    Http::fake(['*/review' => Http::response('', 500)]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(503)
        ->assertJsonPath('type', 'https://corex.app/problems/fsrs-unavailable')
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->assertDatabaseCount('reports', 0);
    $this->assertDatabaseCount('pattern_states', 0);
});
