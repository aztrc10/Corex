<?php

namespace App\Services\Practice;

use App\Services\Catalog\ProblemPlatform;

/**
 * Orders the problems of a pattern for one user: one they have not tried yet, then one from a judge they use,
 * then the closest to their level, then the one they tried longest ago. Without a profile only the attempts
 * decide, so the order is the plain rotation.
 */
final class ProblemFit
{
    private const DIFFICULTY_STEP = ['easy' => 0, 'medium' => 1, 'hard' => 2];

    /**
     * A composite sort key. Each part has a fixed width, so keys compare correctly as text; timestamps sort as
     * text and the padded id keeps ties stable.
     *
     * @param  object{id: int|string, platform: string|null, difficulty: string|null, rating: int|string|null, last_attempt: string|null}  $problem
     */
    public function key(?PracticeProfile $profile, object $problem): string
    {
        $platform = $problem->platform === null ? null : ProblemPlatform::tryFrom($problem->platform);

        return sprintf(
            '%d|%d|%d|%s|%010d',
            $problem->last_attempt === null ? 0 : 1,
            $profile === null || $profile->prefers($platform) ? 0 : 1,
            $profile === null ? 0 : $this->distance($profile, $platform, $problem),
            (string) $problem->last_attempt,
            (int) $problem->id,
        );
    }

    /**
     * 0 on target, 1 a step away, 2 further. On a judge where both the user and the problem have a rating, the
     * target is a band from 100 below to 300 above the user's rating; elsewhere it is the difficulty of their level.
     *
     * @param  object{difficulty: string|null, rating: int|string|null}  $problem
     */
    private function distance(PracticeProfile $profile, ?ProblemPlatform $platform, object $problem): int
    {
        $userRating = $profile->ratingOn($platform);

        if ($userRating !== null && $problem->rating !== null) {
            $gap = (int) $problem->rating - $userRating;

            return match (true) {
                $gap >= -100 && $gap <= 300 => 0,
                $gap >= -400 && $gap <= 600 => 1,
                default => 2,
            };
        }

        $step = self::DIFFICULTY_STEP[$problem->difficulty ?? ''] ?? null;

        return $step === null ? 2 : abs($step - self::DIFFICULTY_STEP[$profile->targetDifficulty()]);
    }
}
