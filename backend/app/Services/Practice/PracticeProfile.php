<?php

namespace App\Services\Practice;

use App\Models\User;
use App\Services\Catalog\ProblemPlatform;

/**
 * What a user practises for, as they answered it: the goal (interview prep, competitive programming or both),
 * their level, the judges they use, the rating they hold on judges that rate problems, and the patterns they
 * declared they already know. It tailors suggestions; it never touches the FSRS memory.
 */
final readonly class PracticeProfile
{
    public const GOALS = ['interview', 'competitive', 'both'];

    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    /**
     * @param  list<string>  $platforms
     * @param  array<string, int>  $ratings
     * @param  list<int>  $knownPatternIds
     */
    public function __construct(
        public string $goal,
        public string $level,
        public array $platforms,
        public array $ratings,
        public array $knownPatternIds,
    ) {}

    /**
     * The profile the user saved, or null while they have not answered it.
     */
    public static function of(User $user): ?self
    {
        $practice = $user->practice;

        if (! is_array($practice)) {
            return null;
        }

        return new self(
            $practice['goal'],
            $practice['level'],
            $practice['platforms'] ?? [],
            $practice['ratings'] ?? [],
            $practice['known_pattern_ids'] ?? [],
        );
    }

    /**
     * The difficulty a problem should have to stretch this user without stalling them.
     */
    public function targetDifficulty(): string
    {
        return match ($this->level) {
            'beginner' => 'easy',
            'intermediate' => 'medium',
            default => 'hard',
        };
    }

    public function prefers(?ProblemPlatform $platform): bool
    {
        return $platform !== null && in_array($platform->value, $this->platforms, true);
    }

    public function ratingOn(?ProblemPlatform $platform): ?int
    {
        return $platform?->hasRatingScale() ? ($this->ratings[$platform->value] ?? null) : null;
    }
}
