<?php

namespace App\Services\Fsrs;

/**
 * Health label for a pattern based on its FSRS state and stability (in days).
 * Shared by the report feedback and the user's overview/catalog views.
 */
final class PatternStrength
{
    /**
     * Below this stability (in days), a "review" pattern is still fragile.
     */
    private const FRAGILE_THRESHOLD_DAYS = 7.0;

    /**
     * At or above this stability (in days), a "review" pattern is solid.
     */
    private const SOLID_THRESHOLD_DAYS = 21.0;

    public static function for(string $state, ?float $stability): string
    {
        if ($state !== 'review' || $stability === null) {
            return 'building';
        }

        if ($stability < self::FRAGILE_THRESHOLD_DAYS) {
            return 'fragile';
        }

        if ($stability < self::SOLID_THRESHOLD_DAYS) {
            return 'growing';
        }

        return 'solid';
    }
}
