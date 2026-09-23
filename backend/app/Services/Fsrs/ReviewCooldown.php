<?php

namespace App\Services\Fsrs;

use Carbon\CarbonInterface;

/**
 * Freeze window for a pattern that is already scheduled far out. The attempt is still recorded,
 * but FSRS is not recalculated, so repeating a pattern the user already knows well cannot pull
 * its calendar forward. Shared by the report endpoint and the guided review queue, which only
 * offers patterns this window would not freeze.
 */
final class ReviewCooldown
{
    /**
     * If the next review is already this many hours away, the schedule is frozen.
     */
    public const HOURS = 12;

    public static function isActive(?CarbonInterface $due, CarbonInterface $now): bool
    {
        return $due !== null && self::hoursUntil($due, $now) >= self::HOURS;
    }

    /**
     * Hours the user still has to wait before a new attempt moves the schedule again.
     */
    public static function remainingHours(CarbonInterface $due, CarbonInterface $now): int
    {
        return (int) ceil(self::hoursUntil($due, $now) - self::HOURS);
    }

    /**
     * Negative once the review is overdue.
     */
    private static function hoursUntil(CarbonInterface $due, CarbonInterface $now): float
    {
        return $now->diffInHours($due, false);
    }
}
