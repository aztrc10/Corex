<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/*
 * The clock sits on 2026-10-08 at 09:00 in Mexico City (15:00 UTC). An interview on 2026-10-20 caps reviews at the
 * start of 2026-10-19 there (06:00 UTC), and spreads the moved ones over 2026-10-13 to 2026-10-19.
 */
beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-10-08T15:00:00Z'));
});

/**
 * A practice profile on the interview goal, with the given fields replaced.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function interviewProfile(array $overrides = []): array
{
    return array_merge([
        'goal' => 'interview',
        'level' => 'intermediate',
        'platforms' => ['leetcode'],
        'ratings' => [],
        'known_pattern_ids' => [],
        'interview_date' => '2026-10-20',
    ], $overrides);
}

/**
 * A reviewed pattern of the given track, due on the given date.
 */
function reviewedPattern(User $user, string $track, string $due): PatternState
{
    return PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => Pattern::factory()->create(['track' => $track])->id,
        'next_review_due' => Carbon::parse($due),
    ]);
}

it('moves the interview reviews due after the deadline into the final week, spread over its emptiest days', function (): void {
    $user = User::factory()->practising('interview', 'intermediate', ['leetcode'])->create();
    $interview = reviewedPattern($user, 'interview', '2026-11-30T15:00:00Z');
    $shared = reviewedPattern($user, 'both', '2026-12-15T15:00:00Z');
    $competitive = reviewedPattern($user, 'competitive', '2026-12-01T15:00:00Z');
    $alreadyBefore = reviewedPattern($user, 'interview', '2026-10-15T15:00:00Z');
    $memory = $interview->only(['stability', 'difficulty', 'last_review', 'state']);

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile())
        ->assertOk()
        ->assertJsonPath('data.practice.interview_date', '2026-10-20');

    expect($interview->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-10-19T06:00:00Z'))
        ->natural_due->toEqual(Carbon::parse('2026-11-30T15:00:00Z'))
        ->and($interview->fresh()->only(['stability', 'difficulty', 'last_review', 'state']))->toEqual($memory)
        ->and($shared->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-10-18T06:00:00Z'))
        ->natural_due->toEqual(Carbon::parse('2026-12-15T15:00:00Z'))
        ->and($competitive->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-12-01T15:00:00Z'))
        ->natural_due->toBeNull()
        ->and($alreadyBefore->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-10-15T15:00:00Z'))
        ->natural_due->toBeNull();
});

it('puts every moved review back on its FSRS date when the user leaves the interview goal', function (): void {
    $user = User::factory()->practising('interview', 'intermediate', ['leetcode'])->create();
    $state = reviewedPattern($user, 'interview', '2026-11-30T15:00:00Z');
    Report::factory()->create(['user_id' => $user->id, 'pattern_id' => $state->pattern_id, 'problem_id' => Problem::factory()->create()->id]);
    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile())->assertOk();
    $memory = $state->fresh()->only(['stability', 'difficulty', 'last_review', 'state']);

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['goal' => 'competitive', 'platforms' => ['codeforces']]))
        ->assertOk()
        ->assertJsonMissingPath('data.practice.interview_date');

    expect($state->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-11-30T15:00:00Z'))
        ->natural_due->toBeNull()
        ->and($state->fresh()->only(['stability', 'difficulty', 'last_review', 'state']))->toEqual($memory)
        ->and($user->fresh()->practice)->not->toHaveKey('interview_date');
    $this->assertDatabaseCount('reports', 1);
});

it('puts the moved reviews back when the interview date is removed', function (): void {
    $user = User::factory()->practising('interview', 'intermediate', ['leetcode'])->create();
    $state = reviewedPattern($user, 'interview', '2026-11-30T15:00:00Z');
    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile())->assertOk();

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['interview_date' => null]))->assertOk();

    expect($state->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-11-30T15:00:00Z'))
        ->natural_due->toBeNull();
});

it('moves the reviews again against a new interview date, from their FSRS dates', function (): void {
    $user = User::factory()->practising('interview', 'intermediate', ['leetcode'])->create();
    $state = reviewedPattern($user, 'interview', '2026-11-30T15:00:00Z');
    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile())->assertOk();

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['interview_date' => '2026-11-10']))->assertOk();

    expect($state->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-11-09T06:00:00Z'))
        ->natural_due->toEqual(Carbon::parse('2026-11-30T15:00:00Z'));
});

it('leaves the schedule alone when a save keeps the same interview', function (): void {
    $user = User::factory()->practising('interview', 'intermediate', ['leetcode'])->create();
    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile())->assertOk();
    $later = reviewedPattern($user, 'interview', '2026-11-30T15:00:00Z');

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['level' => 'advanced']))->assertOk();

    expect($later->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-11-30T15:00:00Z'))
        ->natural_due->toBeNull();
});

it('drops an interview date sent with another goal instead of storing it', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['goal' => 'general']))
        ->assertOk()
        ->assertJsonMissingPath('data.practice.interview_date');

    expect($user->fresh()->practice)->not->toHaveKey('interview_date');
});

it('rejects an interview date that is not after today or is more than a year away with 422', function (string $date, string $message): void {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/user/practice', interviewProfile(['interview_date' => $date]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['interview_date' => $message]);

    expect($user->fresh()->practice)->toBeNull();
})->with([
    'today' => ['2026-10-08', 'La fecha de la entrevista debe ser posterior a hoy.'],
    'past' => ['2026-09-30', 'La fecha de la entrevista debe ser posterior a hoy.'],
    'beyond a year' => ['2027-10-09', 'La fecha de la entrevista no puede estar a más de un año.'],
    'not a date' => ['20/10/2026', 'La fecha de la entrevista debe tener el formato AAAA-MM-DD.'],
]);

it('asks FSRS to cap an interview review at the deadline and spreads the capped one over the final week', function (): void {
    $user = User::factory()->state(['practice' => interviewProfile()])->create();
    $pattern = Pattern::factory()->interviewOnly()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    reviewedPattern($user, 'interview', '2026-10-19T08:00:00Z');
    Http::fake(['*/review' => Http::response(fsrsResponse([
        'next_review_due' => '2026-10-19T06:00:00Z',
        'natural_due' => '2026-12-01T15:00:00Z',
    ]))]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    Http::assertSent(fn ($request) => Carbon::parse($request['due_cap'])->equalTo(Carbon::parse('2026-10-19T06:00:00Z')));
    expect($response->json('message'))->toContain('Lo adelantamos para que llegues fresco a tu entrevista.');
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => '2026-10-18 06:00:00',
        'natural_due' => '2026-12-01 15:00:00',
    ]);
});

it('sends no cap for a pattern only competitive programming practises, and says why', function (): void {
    $user = User::factory()->state(['practice' => interviewProfile()])->create();
    $pattern = Pattern::factory()->competitiveOnly()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    Http::fake(['*/review' => Http::response(fsrsResponse())]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    Http::assertSent(fn ($request) => $request['due_cap'] === null);
    expect($response->json('message'))->toContain('Es un patrón de programación competitiva, así que tu entrevista no cambia su repaso.');
    $this->assertDatabaseHas('pattern_states', ['pattern_id' => $pattern->id, 'natural_due' => null]);
});

it('sends no cap and says nothing of the interview once it is tomorrow, or without one', function (array $practice): void {
    $user = User::factory()->state(['practice' => $practice])->create();
    $pattern = Pattern::factory()->competitiveOnly()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    Http::fake(['*/review' => Http::response(fsrsResponse())]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    Http::assertSent(fn ($request) => $request['due_cap'] === null);
    expect($response->json('message'))->not->toContain('entrevista');
})->with([
    'interview tomorrow' => [interviewProfile(['interview_date' => '2026-10-09'])],
    'competitive goal' => [interviewProfile(['goal' => 'competitive', 'interview_date' => null])],
]);

it('drops interview dates already behind their users and restores the reviews they moved', function (): void {
    $past = User::factory()->state(['practice' => interviewProfile(['interview_date' => '2026-10-07', 'ratings_checked_at' => '2026-10-01T00:00:00+00:00'])])->create();
    $moved = reviewedPattern($past, 'interview', '2026-10-06T06:00:00Z');
    $moved->forceFill(['natural_due' => Carbon::parse('2026-11-20T15:00:00Z')])->save();
    $upcoming = User::factory()->state(['practice' => interviewProfile()])->create();

    $this->artisan('practice:release-interview-deadlines')
        ->expectsOutput('Interview dates released: 1.')
        ->assertSuccessful();

    expect($past->fresh()->practice)->not->toHaveKey('interview_date')
        ->and($past->fresh()->practice['goal'])->toBe('interview')
        ->and($past->fresh()->practice['ratings_checked_at'])->toBe('2026-10-01T00:00:00+00:00')
        ->and($moved->fresh())
        ->next_review_due->toEqual(Carbon::parse('2026-11-20T15:00:00Z'))
        ->natural_due->toBeNull()
        ->and($upcoming->fresh()->practice['interview_date'])->toBe('2026-10-20');
});
