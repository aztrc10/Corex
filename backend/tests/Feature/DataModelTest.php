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
| Slugs (the public catalog key)
|--------------------------------------------------------------------------
*/

it('derives the slug from the name or title when none is given', function (): void {
    $pattern = Pattern::create(['name' => 'Two Pointers', 'tier' => 1]);
    $problem = Problem::create(['title' => 'Valid Palindrome']);

    expect($pattern->slug)->toBe('two-pointers')
        ->and($problem->slug)->toBe('valid-palindrome');
});

it('regenerates the slug on rename and keeps one set explicitly', function (): void {
    $pattern = Pattern::create(['name' => 'Two Pointers', 'tier' => 1]);
    $explicit = Pattern::create(['name' => 'Sliding Window', 'slug' => 'window-7', 'tier' => 1]);

    $pattern->update(['name' => 'Fast and Slow Pointers']);
    $explicit->update(['tier' => 2]);

    expect($pattern->slug)->toBe('fast-and-slow-pointers')
        ->and($explicit->slug)->toBe('window-7');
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

it('derives retention and strength from the stored memory state', function (): void {
    $this->travelTo('2026-09-20 10:00:00');
    $reviewed = PatternState::factory()->create(['state' => 'review', 'stability' => 30.0, 'last_review' => '2026-08-21 10:00:00']);
    $fresh = PatternState::factory()->create();

    expect($reviewed->retention)->toEqualWithDelta(0.9, 0.0001)
        ->and($reviewed->strength)->toBe('solid')
        ->and($fresh->retention)->toBeNull()
        ->and($fresh->strength)->toBe('building');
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
