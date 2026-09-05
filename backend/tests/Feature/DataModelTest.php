<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\QueryException;

/*
|--------------------------------------------------------------------------
| Pattern <-> Problem (M2M)
|--------------------------------------------------------------------------
*/

it('links problems and patterns both ways', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();

    $pattern->problems()->attach($problem);

    expect($pattern->problems)->toHaveCount(1)
        ->and($problem->fresh()->patterns)->toHaveCount(1)
        ->and($problem->patterns->first()->is($pattern))->toBeTrue();
});

it('lets one problem practice many patterns', function (): void {
    $problem = Problem::factory()->create();
    $patterns = Pattern::factory()->count(3)->create();

    $problem->patterns()->attach($patterns);

    expect($problem->patterns)->toHaveCount(3);
});

/*
|--------------------------------------------------------------------------
| Prerequisites (self-referencing DAG)
|--------------------------------------------------------------------------
*/

it('resolves prerequisites and dependents inversely', function (): void {
    $advanced = Pattern::factory()->create();
    $basic = Pattern::factory()->create();

    $advanced->prerequisites()->attach($basic);

    expect($advanced->prerequisites->first()->is($basic))->toBeTrue()
        ->and($basic->dependents->first()->is($advanced))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| PatternState (FSRS upsert key)
|--------------------------------------------------------------------------
*/

it('enforces a unique (user_id, pattern_id) on pattern_states', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    PatternState::factory()->for($user)->for($pattern)->create();

    PatternState::factory()->for($user)->for($pattern)->create();
})->throws(QueryException::class);

it('defaults a fresh pattern state to the learning state', function (): void {
    $state = PatternState::factory()->create();

    expect($state->state)->toBe('learning')
        ->and($state->stability)->toBeNull()
        ->and($state->difficulty)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Reports (immutable)
|--------------------------------------------------------------------------
*/

it('creates a report tied to a user, problem and pattern', function (): void {
    $report = Report::factory()->create();

    expect($report->user)->not->toBeNull()
        ->and($report->problem)->not->toBeNull()
        ->and($report->pattern)->not->toBeNull();
});

it('never tracks an updated_at on reports', function (): void {
    $report = Report::factory()->create();

    expect($report->created_at)->not->toBeNull()
        ->and(Report::UPDATED_AT)->toBeNull()
        ->and($report->getAttributes())->not->toHaveKey('updated_at');
});
