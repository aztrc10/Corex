<?php

namespace App\Services\Fsrs;

/**
 * Health label for a pattern based on its FSRS state and stability (in days).
 * Shared by the report feedback and the user's overview/catalog views.
 */
final class PatternStrength
{
    /**
     * Below this stability (in days), a pattern is still being built: a first attempt short of easy, or one
     * just forgotten.
     */
    public const BUILDING_THRESHOLD_DAYS = 3.0;

    /**
     * Below this stability (in days), a "review" pattern is still fragile.
     */
    public const FRAGILE_THRESHOLD_DAYS = 7.0;

    /**
     * At or above this stability (in days), a "review" pattern is solid.
     */
    public const SOLID_THRESHOLD_DAYS = 21.0;

    public static function for(string $state, ?float $stability): string
    {
        if ($state !== 'review' || $stability === null || $stability < self::BUILDING_THRESHOLD_DAYS) {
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
