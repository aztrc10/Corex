<?php

use App\Services\Fsrs\FsrsResultData;
use App\Services\Fsrs\ReviewFeedback;
use Illuminate\Support\Carbon;

/**
 * @param  array<string, mixed>  $overrides
 */
function fsrsResult(array $overrides = []): FsrsResultData
{
    $data = array_merge([
        'state' => 'review',
        'step' => null,
        'stability' => 12.4,
        'difficulty' => 6.7,
        'nextReviewDue' => Carbon::parse('2026-09-18T10:00:00Z'),
        'lastReview' => Carbon::parse('2026-09-06T10:00:00Z'),
        'retrievability' => 1.0,
        'retrievabilityBefore' => 0.87,
    ], $overrides);

    return new FsrsResultData(...$data);
}

/*
|--------------------------------------------------------------------------
| First review
|--------------------------------------------------------------------------
*/

it('marks the first review as advancing the schedule with building strength', function (): void {
    $feedback = ReviewFeedback::for(null, 'solved', fsrsResult(['state' => 'learning', 'stability' => 2.3]));

    expect($feedback->scheduleAdvanced)->toBeTrue()
        ->and($feedback->strength)->toBe('building')
        ->and($feedback->message)->toContain('Primer repaso');
});

/*
|--------------------------------------------------------------------------
| Failed result: supportive tone, never "¡Bien!"
|--------------------------------------------------------------------------
*/

it('gives a supportive message on a failed result, never a celebratory one', function (): void {
    $feedback = ReviewFeedback::for(4.9, 'failed', fsrsResult(['state' => 'relearning', 'stability' => 1.2]));

    expect($feedback->message)->not->toContain('¡Bien!')
        ->and($feedback->message)->not->toContain('¡Excelente!')
        ->and($feedback->strength)->toBe('building'); // not "review" state
});

/*
|--------------------------------------------------------------------------
| Fragile pattern that still advances
|--------------------------------------------------------------------------
*/

it('warns that a fragile pattern still needs prompt review even when it advanced', function (): void {
    $feedback = ReviewFeedback::for(0.5, 'solved', fsrsResult(['state' => 'review', 'stability' => 0.66]));

    expect($feedback->scheduleAdvanced)->toBeTrue()
        ->and($feedback->strength)->toBe('fragile')
        ->and($feedback->message)->toContain('todavía está frágil');
});

/*
|--------------------------------------------------------------------------
| Solid pattern
|--------------------------------------------------------------------------
*/

it('celebrates a solid pattern', function (): void {
    $feedback = ReviewFeedback::for(15.0, 'solved', fsrsResult(['state' => 'review', 'stability' => 25.0]));

    expect($feedback->strength)->toBe('solid')
        ->and($feedback->message)->toContain('¡Excelente!');
});

/*
|--------------------------------------------------------------------------
| Same-day repeat: schedule did not advance
|--------------------------------------------------------------------------
*/

it('reports that the schedule did not advance on a same-day repeat', function (): void {
    $feedback = ReviewFeedback::for(4.9, 'solved', fsrsResult(['state' => 'review', 'stability' => 4.9]));

    expect($feedback->scheduleAdvanced)->toBeFalse()
        ->and($feedback->message)->toContain('Practicar más problemas');
});

it('does not count a marginal stability bump as a real advance', function (): void {
    // 4.9 -> 4.92 is only +0.4% growth, below the 5% "real advance" threshold.
    $feedback = ReviewFeedback::for(4.9, 'solved', fsrsResult(['state' => 'review', 'stability' => 4.92]));

    expect($feedback->scheduleAdvanced)->toBeFalse()
        ->and($feedback->message)->toContain('Practicar más problemas');
});

it('counts growth at or above the threshold as a real advance', function (): void {
    // 4.9 -> 5.15 is ~+5.1% growth, at/above the threshold.
    $feedback = ReviewFeedback::for(4.9, 'solved', fsrsResult(['state' => 'review', 'stability' => 5.15]));

    expect($feedback->scheduleAdvanced)->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Strength thresholds
|--------------------------------------------------------------------------
*/

it('classifies strength by the stability thresholds', function (float $stability, string $expected): void {
    $feedback = ReviewFeedback::for(0.0, 'solved', fsrsResult(['state' => 'review', 'stability' => $stability]));

    expect($feedback->strength)->toBe($expected);
})->with([
    'just below fragile threshold' => [6.9, 'fragile'],
    'exactly at growing threshold' => [7.0, 'growing'],
    'just below solid threshold' => [20.9, 'growing'],
    'exactly at solid threshold' => [21.0, 'solid'],
]);

/*
|--------------------------------------------------------------------------
| Imminent review: relative phrasing instead of a date
|--------------------------------------------------------------------------
*/

it('phrases an imminent (sub-day) review in minutes, not a date', function (): void {
    $feedback = ReviewFeedback::for(
        null,
        'solved',
        fsrsResult(['state' => 'learning', 'stability' => 2.3, 'nextReviewDue' => now()->addMinutes(10)]),
        'America/Mexico_City',
    );

    expect($feedback->message)->toContain('minuto'); // e.g. "en 10 minutos", not a calendar date
});

it('phrases a review days away as an absolute date', function (): void {
    $feedback = ReviewFeedback::for(
        null,
        'solved',
        fsrsResult(['nextReviewDue' => now()->addDays(11)]),
        'America/Mexico_City',
    );

    expect($feedback->message)->toContain(' de ')       // "...el 20 de septiembre de 2026"
        ->and($feedback->message)->not->toContain('minuto');
});

/*
|--------------------------------------------------------------------------
| Cooldown (schedule frozen)
|--------------------------------------------------------------------------
*/

it('never advances during a cooldown and dates the next review in the display timezone', function (): void {
    $feedback = ReviewFeedback::cooldown('review', 30.0, Carbon::parse('2026-09-20T03:00:00Z'), 'America/Mexico_City');

    expect($feedback->scheduleAdvanced)->toBeFalse()
        ->and($feedback->strength)->toBe('solid')
        ->and($feedback->message)->toBe('Tu práctica quedó registrada. Repasar de más te ayuda a entender el patrón, pero para mantener la consistencia de tu aprendizaje no adelantamos su calendario: tu próximo repaso es el 19 de septiembre de 2026.');
});
