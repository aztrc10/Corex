<?php

namespace App\Services\Practice;

use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\ProblemPlatform;
use Illuminate\Support\Carbon;

/**
 * Whether a competitive user's typed rating looks behind, from their own reports only: on each judge they have a
 * rating on, the distinct problems they solved rated well above it since they last saved their profile. Corex never
 * asks the judge; the user checks their rating there and updates it by hand.
 */
final class RatingCheck
{
    /**
     * How far above the user's rating a solved problem has to be to count.
     */
    private const GAP = 200;

    /**
     * Distinct problems it takes before the reminder shows.
     */
    private const MIN_SOLVED = 3;

    /**
     * @return list<array{platform: string, rating: int, above: int, solved_above: int}>
     */
    public function for(User $user): array
    {
        $profile = PracticeProfile::of($user);

        if ($profile?->goal !== 'competitive') {
            return [];
        }

        $reminders = [];

        foreach (ProblemPlatform::cases() as $platform) {
            $rating = $profile->ratingOn($platform);

            if ($rating === null) {
                continue;
            }

            $above = $rating + self::GAP;
            $solvedAbove = $this->solvedAbove($user, $platform, $above, $profile->ratingsCheckedAt);

            if ($solvedAbove >= self::MIN_SOLVED) {
                $reminders[] = ['platform' => $platform->value, 'rating' => $rating, 'above' => $above, 'solved_above' => $solvedAbove];
            }
        }

        return $reminders;
    }

    /**
     * Distinct problems of the judge solved at or above the floor. A catalog problem carries its own rating; one
     * outside the catalog, the rating its reporter gave.
     */
    private function solvedAbove(User $user, ProblemPlatform $platform, int $floor, ?string $since): int
    {
        return Report::query()
            ->leftJoin('problems', 'problems.id', '=', 'reports.problem_id')
            ->leftJoin('external_problems', 'external_problems.id', '=', 'reports.external_problem_id')
            ->where('reports.user_id', $user->id)
            ->whereIn('reports.result', ['solved', 'easy_solved'])
            ->whereRaw('COALESCE(problems.platform, external_problems.platform) = ?', [$platform->value])
            ->whereRaw('COALESCE(problems.rating, reports.problem_rating) >= ?', [$floor])
            ->when($since, fn ($reports, string $since) => $reports->where('reports.created_at', '>', Carbon::parse($since)))
            ->get(['reports.problem_id', 'reports.external_problem_id'])
            ->unique(fn (Report $report): string => $report->problem_id !== null ? "p{$report->problem_id}" : "e{$report->external_problem_id}")
            ->count();
    }
}
