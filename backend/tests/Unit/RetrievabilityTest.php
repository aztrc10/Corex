<?php

use App\Services\Fsrs\Retrievability;
use Illuminate\Support\Carbon;

it('is certain right after a review', function (): void {
    $now = Carbon::parse('2026-09-14T10:00:00Z');

    expect(Retrievability::at(10.0, $now, $now))->toBe(1.0);
});

it('falls to the desired retention once elapsed time equals stability', function (): void {
    // FSRS defines stability as the interval at which recall probability drops to 90%.
    expect(Retrievability::forElapsedDays(12.4, 12.4))->toEqualWithDelta(0.9, 0.0001);
});

it('returns null without a memory state', function (): void {
    $now = Carbon::parse('2026-09-14T10:00:00Z');

    expect(Retrievability::at(null, $now, $now))->toBeNull()
        ->and(Retrievability::at(5.0, null, $now))->toBeNull();
});

it('samples a decreasing curve that starts at full retention', function (): void {
    $lastReview = Carbon::parse('2026-09-01T00:00:00Z');
    $points = Retrievability::curve(5.0, $lastReview, $lastReview->copy()->addDays(10), 6);

    expect($points)->toHaveCount(6)
        ->and($points[0]['retention'])->toBe(1.0)
        ->and($points[5]['retention'])->toBeLessThan($points[1]['retention']);
});
