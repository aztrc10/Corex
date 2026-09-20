<?php

use App\Models\PatternState;
use App\Services\Fsrs\ForgettingCurve;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// The curve reads an Eloquent model, so it needs the app booted for attribute casting. It never
// persists anything, hence no RefreshDatabase.
uses(TestCase::class);

const LAST_REVIEW = '2026-09-12T10:00:00Z';

const NOW = '2026-09-14T10:00:00Z';

/**
 * An unsaved state with scalar keys, so the factory never reaches the database.
 *
 * @param  array<string, mixed>  $attributes
 */
function curveState(array $attributes = []): PatternState
{
    return PatternState::factory()->makeOne(array_merge([
        'user_id' => 1,
        'pattern_id' => 1,
        'state' => 'review',
        'stability' => 10.0,
        'last_review' => Carbon::parse(LAST_REVIEW),
        'next_review_due' => Carbon::parse(LAST_REVIEW)->addDays(10),
    ], $attributes));
}

it('samples the detailed curve densely', function (): void {
    $curve = ForgettingCurve::detailed(curveState(), Carbon::parse(NOW));

    expect($curve['desired_retention'])->toBe(0.9)
        ->and($curve['points'])->toHaveCount(24)
        ->and($curve['points'][0]['retention'])->toEqualWithDelta(1.0, 0.001)
        ->and($curve['points'][23]['retention'])->toBeLessThan($curve['points'][1]['retention']);
});

it('samples the preview curve more coarsely', function (): void {
    $curve = ForgettingCurve::preview(curveState(), Carbon::parse(NOW));

    expect($curve['desired_retention'])->toBe(0.9)
        ->and($curve['points'])->toHaveCount(16);
});

it('has no curve to draw without a usable memory state', function (array $attributes): void {
    $now = Carbon::parse(NOW);

    expect(ForgettingCurve::detailed(curveState($attributes), $now))->toBeNull()
        ->and(ForgettingCurve::preview(curveState($attributes), $now))->toBeNull();
})->with([
    'never practiced' => [['stability' => null]],
    'no last review' => [['last_review' => null]],
    // Sampling this would divide by zero inside Retrievability.
    'zero stability' => [['stability' => 0.0]],
]);
