<?php

namespace App\Services\Overview;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\ForgettingCurve;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class UserOverview
{
    private const ACTIVITY_DAYS = 14;

    private const AVERAGE_DURATION_DAYS = 30;

    private const WEEK_DAYS = 7;

    /**
     * @return array{
     *     result_breakdown: array{easy_solved: int, solved: int, hinted: int, failed: int},
     *     reports_last_7_days: int,
     *     average_review_duration: float|null,
     *     strength_breakdown: array{building: int, fragile: int, growing: int, solid: int},
     *     reviews: array{pending: int, overdue: int, due_this_week: int},
     *     activity: list<array{date: string, count: int}>,
     *     review_queue: list<array{pattern: Pattern, state: PatternState, retention: float|null}>,
     *     last_report: Report|null,
     *     last_practiced: array{state: PatternState|null, retention: float|null, strength: string|null, attempts: int, curve: array<string, mixed>|null}|null
     * }
     */
    public function for(int $userId, CarbonInterface $now, string $timezone): array
    {
        $states = PatternState::where('user_id', $userId)->get();

        $strengthBreakdown = ['building' => 0, 'fragile' => 0, 'growing' => 0, 'solid' => 0];
        foreach ($states as $state) {
            $strengthBreakdown[PatternStrength::for($state->state, $state->stability)]++;
        }

        $resultBreakdown = array_merge(
            ['easy_solved' => 0, 'solved' => 0, 'hinted' => 0, 'failed' => 0],
            Report::where('user_id', $userId)
                ->selectRaw('result, COUNT(*) as total')
                ->groupBy('result')
                ->pluck('total', 'result')
                ->map(fn ($total): int => (int) $total)
                ->all(),
        );

        $averageDuration = Report::where('user_id', $userId)
            ->whereNotNull('review_duration')
            ->where('created_at', '>=', $now->copy()->subDays(self::AVERAGE_DURATION_DAYS))
            ->avg('review_duration');

        $reportsLastWeek = Report::where('user_id', $userId)
            ->where('created_at', '>=', $now->copy()->subDays(self::WEEK_DAYS))
            ->count();

        $lastReport = Report::where('user_id', $userId)
            ->with(['pattern', 'problem', 'externalProblem'])
            ->latest('created_at')
            ->latest('id')
            ->first();

        $lastPracticed = null;
        if ($lastReport) {
            $lastState = $states->firstWhere('pattern_id', $lastReport->pattern_id);
            $lastPracticed = [
                'state' => $lastState,
                'retention' => $lastState ? Retrievability::at($lastState->stability, $lastState->last_review, $now) : null,
                'strength' => $lastState ? PatternStrength::for($lastState->state, $lastState->stability) : null,
                'attempts' => Report::where('user_id', $userId)->where('pattern_id', $lastReport->pattern_id)->count(),
                'curve' => $lastState ? ForgettingCurve::preview($lastState, $now) : null,
            ];
        }

        return [
            'result_breakdown' => $resultBreakdown,
            'reports_last_7_days' => $reportsLastWeek,
            'average_review_duration' => $averageDuration === null ? null : (float) $averageDuration,
            'strength_breakdown' => $strengthBreakdown,
            'reviews' => $this->reviewCounts($states, $now, $timezone),
            'activity' => $this->activity($userId, $now, $timezone),
            'review_queue' => $this->scheduledPatterns($states, $now),
            'last_report' => $lastReport,
            'last_practiced' => $lastPracticed,
        ];
    }

    /**
     * @param  Collection<int, PatternState>  $states
     * @return array{pending: int, overdue: int, due_this_week: int}
     */
    private function reviewCounts(Collection $states, CarbonInterface $now, string $timezone): array
    {
        $endOfToday = $now->copy()->timezone($timezone)->endOfDay();
        $weekAhead = $now->copy()->addDays(self::WEEK_DAYS);
        $counts = ['pending' => 0, 'overdue' => 0, 'due_this_week' => 0];

        foreach ($states as $state) {
            $due = $state->next_review_due;
            if ($due === null) {
                continue;
            }

            $counts['pending'] += (int) $due->lte($endOfToday);
            $counts['overdue'] += (int) $due->lt($now);
            $counts['due_this_week'] += (int) $due->lte($weekAhead);
        }

        return $counts;
    }

    /**
     * Report counts per calendar day (in the display timezone), zero-filled, oldest first.
     *
     * @return list<array{date: string, count: int}>
     */
    private function activity(int $userId, CarbonInterface $now, string $timezone): array
    {
        $firstDay = $now->copy()->timezone($timezone)->startOfDay()->subDays(self::ACTIVITY_DAYS - 1);

        $countsByDay = Report::where('user_id', $userId)
            ->where('created_at', '>=', $firstDay->copy()->utc())
            ->pluck('created_at')
            ->countBy(fn ($createdAt): string => Carbon::parse($createdAt)->timezone($timezone)->toDateString());

        $activity = [];
        for ($offset = 0; $offset < self::ACTIVITY_DAYS; $offset++) {
            $date = $firstDay->copy()->addDays($offset)->toDateString();
            $activity[] = ['date' => $date, 'count' => (int) ($countsByDay[$date] ?? 0)];
        }

        return $activity;
    }

    /**
     * Every started pattern, soonest review first, with its current retention.
     *
     * @param  Collection<int, PatternState>  $states
     * @return list<array{pattern: Pattern, state: PatternState, retention: float|null}>
     */
    private function scheduledPatterns(Collection $states, CarbonInterface $now): array
    {
        $scheduled = $states->whereNotNull('next_review_due')->sortBy('next_review_due')->values();
        $patterns = Pattern::whereIn('id', $scheduled->pluck('pattern_id'))->get()->keyBy('id');

        return $scheduled
            ->filter(fn (PatternState $state): bool => $patterns->has($state->pattern_id))
            ->map(fn (PatternState $state): array => [
                'pattern' => $patterns[$state->pattern_id],
                'state' => $state,
                'retention' => Retrievability::at($state->stability, $state->last_review, $now),
            ])
            ->values()
            ->all();
    }
}
