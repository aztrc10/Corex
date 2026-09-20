<?php

namespace App\Services\Fsrs;

use App\Models\PatternState;
use Carbon\CarbonInterface;

/**
 * Forgetting curves for a pattern's memory state, sampled from the same curve the FSRS service
 * schedules against. Each preset only differs in how far ahead it looks and how densely it samples.
 */
final class ForgettingCurve
{
    /**
     * Samples in the detailed curve, enough to draw a smooth chart.
     */
    private const DETAILED_SAMPLES = 24;

    /**
     * How far past the horizon the preview extends, so the next review is not the last point.
     */
    private const PREVIEW_MARGIN_RATIO = 0.2;

    /**
     * A day, in seconds: the shortest horizon worth plotting.
     */
    private const MINIMUM_SPAN_SECONDS = 86400.0;

    /**
     * Detailed curve, from the last review to twice the scheduled interval (or a bit past today,
     * if later). Null when the pattern has no usable memory state.
     *
     * @return array{desired_retention: float, points: list<array{at: string, retention: float}>}|null
     */
    public static function detailed(PatternState $state, CarbonInterface $now): ?array
    {
        if (! self::isPlottable($state)) {
            return null;
        }

        $intervalSeconds = $state->next_review_due
            ? max(0.0, $state->last_review->diffInSeconds($state->next_review_due))
            : 0.0;
        $elapsedSeconds = max(0.0, $state->last_review->diffInSeconds($now));
        $spanSeconds = max(2 * $intervalSeconds, 1.2 * $elapsedSeconds, self::MINIMUM_SPAN_SECONDS);

        return self::sample($state, $spanSeconds, self::DETAILED_SAMPLES);
    }

    /**
     * Preview curve, from the last review to a bit past the next review (or today, if later).
     * Null when the pattern has no usable memory state.
     *
     * @return array{desired_retention: float, points: list<array{at: string, retention: float}>}|null
     */
    public static function preview(PatternState $state, CarbonInterface $now): ?array
    {
        if (! self::isPlottable($state)) {
            return null;
        }

        $end = $state->next_review_due && $state->next_review_due->gt($now)
            ? $state->next_review_due
            : $now;
        $spanSeconds = max(self::MINIMUM_SPAN_SECONDS, $state->last_review->diffInSeconds($end))
            * (1 + self::PREVIEW_MARGIN_RATIO);

        return self::sample($state, $spanSeconds, null);
    }

    /**
     * A state without a positive stability or a last review has no curve to draw: sampling it would
     * divide by zero inside Retrievability.
     */
    private static function isPlottable(PatternState $state): bool
    {
        return $state->stability !== null
            && $state->stability > 0
            && $state->last_review !== null;
    }

    /**
     * @return array{desired_retention: float, points: list<array{at: string, retention: float}>}
     */
    private static function sample(PatternState $state, float $spanSeconds, ?int $samples): array
    {
        $until = $state->last_review->copy()->addSeconds((int) round($spanSeconds));

        return [
            'desired_retention' => Retrievability::DESIRED_RETENTION,
            'points' => $samples === null
                ? Retrievability::curve($state->stability, $state->last_review, $until)
                : Retrievability::curve($state->stability, $state->last_review, $until, $samples),
        ];
    }
}
