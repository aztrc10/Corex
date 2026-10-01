<?php

namespace App\Services\Patterns;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\ForgettingCurve;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class PatternProgress
{
    private const WEEK_DAYS = 7;

    private const RESULTS = ['easy_solved', 'solved', 'hinted', 'failed'];

    /**
     * @return array{
     *     pattern: Pattern,
     *     state: PatternState|null,
     *     curve: array{desired_retention: float, points: list<array{at: string, retention: float}>}|null,
     *     projection: array{days: int, retention: float}|null,
     *     attempts: array{total: int, by_result: array<string, int>, first_at: string|null, last_at: string|null, last_failed_at: string|null, streak_without_failures: int}
     * }
     */
    public function for(int $userId, Pattern $pattern, CarbonInterface $now): array
    {
        $state = PatternState::where('user_id', $userId)
            ->where('pattern_id', $pattern->id)
            ->first();

        return [
            'pattern' => $pattern,
            'state' => $state,
            'curve' => $state ? ForgettingCurve::detailed($state, $now) : null,
            'projection' => $state ? $this->projectionFor($state, $now) : null,
            'attempts' => $this->attemptStats($userId, $pattern->id),
        ];
    }

    /**
     * Counts and milestones of the user's attempts on one pattern.
     *
     * @return array{total: int, by_result: array<string, int>, first_at: string|null, last_at: string|null, last_failed_at: string|null, streak_without_failures: int}
     */
    private function attemptStats(int $userId, int $patternId): array
    {
        $reports = fn () => Report::where('user_id', $userId)->where('pattern_id', $patternId);

        $counts = $reports()
            ->selectRaw('result, COUNT(*) as aggregate')
            ->groupBy('result')
            ->pluck('aggregate', 'result');

        $byResult = [];
        foreach (self::RESULTS as $result) {
            $byResult[$result] = (int) ($counts[$result] ?? 0);
        }

        $total = array_sum($byResult);
        $lastFailedAt = $reports()->where('result', 'failed')->max('created_at');

        return [
            'total' => $total,
            'by_result' => $byResult,
            'first_at' => $this->toJson($reports()->min('created_at')),
            'last_at' => $this->toJson($reports()->max('created_at')),
            'last_failed_at' => $this->toJson($lastFailedAt),
            'streak_without_failures' => $lastFailedAt === null
                ? $total
                : $reports()->where('created_at', '>', $lastFailedAt)->count(),
        ];
    }

    /**
     * Retention the pattern will have in a week if it is not reviewed before.
     *
     * @return array{days: int, retention: float}|null
     */
    private function projectionFor(PatternState $state, CarbonInterface $now): ?array
    {
        $retention = Retrievability::at($state->stability, $state->last_review, $now->copy()->addDays(self::WEEK_DAYS));

        return $retention === null ? null : ['days' => self::WEEK_DAYS, 'retention' => $retention];
    }

    private function toJson(mixed $timestamp): ?string
    {
        return $timestamp === null ? null : Carbon::parse($timestamp)->toJSON();
    }
}
