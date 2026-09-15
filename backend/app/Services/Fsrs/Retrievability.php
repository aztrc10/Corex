<?php

namespace App\Services\Fsrs;

use Carbon\CarbonInterface;

/**
 * Probability of recalling a pattern at a given moment, using the same forgetting curve as the
 * FSRS microservice (py-fsrs 6.3.2, default parameters). Lets Laravel read retention for any
 * instant without calling the service.
 */
final class Retrievability
{
    /**
     * Target recall probability the FSRS service schedules for (its `desired_retention` default).
     */
    public const DESIRED_RETENTION = 0.9;

    /**
     * FSRS-6 decay: the negated 21st default weight (w20 = 0.1542).
     */
    private const DECAY = -0.1542;

    /**
     * Chosen so that retention equals 0.9 exactly when elapsed days equal stability.
     */
    private const FACTOR = 0.9 ** (1 / self::DECAY) - 1;

    /**
     * Retention at `$moment`, or null when the pattern has no memory state yet.
     */
    public static function at(?float $stability, ?CarbonInterface $lastReview, CarbonInterface $moment): ?float
    {
        if ($stability === null || $stability <= 0 || $lastReview === null) {
            return null;
        }

        $elapsedDays = max(0.0, $lastReview->diffInSeconds($moment) / 86400);

        return self::forElapsedDays($stability, $elapsedDays);
    }

    public static function forElapsedDays(float $stability, float $elapsedDays): float
    {
        return (1 + self::FACTOR * $elapsedDays / $stability) ** self::DECAY;
    }

    /**
     * Evenly spaced samples of the forgetting curve between the last review and `$until`.
     *
     * @return list<array{at: string, retention: float}>
     */
    public static function curve(float $stability, CarbonInterface $lastReview, CarbonInterface $until, int $samples = 16): array
    {
        $spanSeconds = max(1.0, $lastReview->diffInSeconds($until));
        $points = [];

        for ($index = 0; $index < $samples; $index++) {
            $offsetSeconds = $spanSeconds * $index / ($samples - 1);

            $points[] = [
                'at' => $lastReview->copy()->addSeconds((int) round($offsetSeconds))->toJSON(),
                'retention' => self::forElapsedDays($stability, $offsetSeconds / 86400),
            ];
        }

        return $points;
    }
}
