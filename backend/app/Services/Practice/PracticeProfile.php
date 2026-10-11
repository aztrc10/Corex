<?php

namespace App\Services\Practice;

use App\Models\User;
use App\Services\Catalog\ProblemPlatform;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * What a user practises for, as they answered it: the goal (interview prep, competitive programming, or improving
 * their problem solving with the classic patterns),
 * their level, the judges they use, the rating they hold on judges that rate problems, and the patterns they
 * declared they already know. It tailors suggestions; it never touches the FSRS memory.
 */
final readonly class PracticeProfile
{
    public const GOALS = ['interview', 'competitive', 'general'];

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
        public ?string $interviewDate = null,
        public ?string $ratingsCheckedAt = null,
    ) {}

    /**
     * The profile the user saved, or null while they have not answered it.
     */
    public static function of(?User $user): ?self
    {
        $practice = $user?->practice;

        if (! is_array($practice)) {
            return null;
        }

        return new self(
            $practice['goal'],
            $practice['level'],
            $practice['platforms'] ?? [],
            $practice['ratings'] ?? [],
            $practice['known_pattern_ids'] ?? [],
            $practice['interview_date'] ?? null,
            $practice['ratings_checked_at'] ?? null,
        );
    }

    /**
     * The latest moment a review of an interview pattern may land: the start of the day before the interview, in
     * the display timezone. Null outside the interview goal, without a date, or once that moment has passed, since
     * capping a review to the past would leave it overdue for good.
     */
    public function reviewDeadline(CarbonInterface $now): ?Carbon
    {
        if ($this->goal !== 'interview' || $this->interviewDate === null) {
            return null;
        }

        $deadline = Carbon::parse($this->interviewDate, (string) config('app.display_timezone'))->startOfDay()->subDay();

        return $deadline->greaterThan($now) ? $deadline->utc() : null;
    }

    /**
     * Whether the interview date is behind the user, from the day after it on.
     */
    public function interviewIsOver(CarbonInterface $now): bool
    {
        return $this->interviewDate !== null
            && $this->interviewDate < $now->copy()->timezone((string) config('app.display_timezone'))->toDateString();
    }

    /**
     * The pattern track the goal practises: improving one's problem solving uses the interview catalogue.
     */
    public function track(): string
    {
        return $this->goal === 'competitive' ? 'competitive' : 'interview';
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
