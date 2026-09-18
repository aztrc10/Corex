<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserOverviewResource;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Group('Overview', 'Panel del usuario: métricas, estado de memoria y actividad reciente.')]
class UserOverviewController extends Controller
{
    private const ACTIVITY_DAYS = 14;

    private const AVERAGE_DURATION_DAYS = 30;

    private const WEEK_DAYS = 7;

    private const CURVE_MARGIN_RATIO = 0.2;

    #[Endpoint(
        title: 'Resumen del usuario',
        description: 'Métricas del usuario autenticado, repasos pendientes, actividad de los últimos 14 días, cola de repasos con su retención actual, su último report y la curva de retención de su último patrón practicado.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Resumen obtenido correctamente.',
        examples: [new Example([
            'message' => 'Resumen del usuario obtenido correctamente.',
            'data' => [
                'metrics' => [
                    'total_reports' => 128,
                    'reports_last_7_days' => 9,
                    'solved_without_hint' => 87,
                    'average_review_duration_ms' => 860000,
                ],
                'strength_breakdown' => ['building' => 3, 'fragile' => 2, 'growing' => 5, 'solid' => 4],
                'reviews' => ['pending' => 2, 'overdue' => 1, 'due_this_week' => 2],
                'result_breakdown' => ['easy_solved' => 19, 'solved' => 68, 'hinted' => 24, 'failed' => 17],
                'activity' => [['date' => '2026-09-14', 'count' => 2]],
                'review_queue' => [[
                    'pattern' => ['id' => 9, 'pattern_name' => 'Union Find', 'slug' => 'union-find', 'tier' => 3],
                    'next_review_due' => '2026-09-13T10:00:00.000000Z',
                    'retention' => 0.76,
                ]],
                'last_practiced' => [
                    'pattern' => ['id' => 4, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 2, 'description' => 'Ventana que se desliza sobre un arreglo o cadena.', 'sort_order' => 4, 'created_at' => '2026-09-01T00:00:00.000000Z', 'updated_at' => '2026-09-01T00:00:00.000000Z'],
                    'state' => ['id' => 7, 'pattern_id' => 4, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 5.83, 'step' => null, 'last_review' => '2026-09-12T21:04:00.000000Z', 'next_review_due' => '2026-09-24T10:00:00.000000Z', 'retrievability' => 1.0, 'retention' => 0.98, 'strength' => 'growing', 'created_at' => '2026-09-02T18:30:00.000000Z', 'updated_at' => '2026-09-12T21:04:00.000000Z'],
                    'retention' => 0.98,
                    'strength' => 'growing',
                    'attempts' => 17,
                    'curve' => [
                        'desired_retention' => 0.9,
                        'points' => [['at' => '2026-09-12T21:04:00.000000Z', 'retention' => 1.0]],
                    ],
                ],
                'last_report' => [
                    'id' => 128,
                    'result' => 'solved',
                    'review_duration' => 401000,
                    'created_at' => '2026-09-12T21:04:00.000000Z',
                    'problem' => ['id' => 31, 'problem_name' => 'Longest Repeating Character Replacement', 'slug' => 'longest-repeating-character-replacement', 'url' => 'https://leetcode.com/problems/longest-repeating-character-replacement/', 'difficulty' => 'medium'],
                    'pattern' => ['id' => 4, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 2],
                ],
            ],
        ], 'Overview del usuario')]
    )]
    public function userOverview(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now();
        $timezone = (string) config('app.display_timezone');

        $states = PatternState::where('user_id', $user->id)->get();

        $strengthBreakdown = ['building' => 0, 'fragile' => 0, 'growing' => 0, 'solid' => 0];
        foreach ($states as $state) {
            $strengthBreakdown[PatternStrength::for($state->state, $state->stability)]++;
        }

        $resultBreakdown = array_merge(
            ['easy_solved' => 0, 'solved' => 0, 'hinted' => 0, 'failed' => 0],
            Report::where('user_id', $user->id)
                ->selectRaw('result, COUNT(*) as total')
                ->groupBy('result')
                ->pluck('total', 'result')
                ->map(fn ($total): int => (int) $total)
                ->all(),
        );

        $averageDuration = Report::where('user_id', $user->id)
            ->whereNotNull('review_duration')
            ->where('created_at', '>=', $now->copy()->subDays(self::AVERAGE_DURATION_DAYS))
            ->avg('review_duration');

        $reportsLastWeek = Report::where('user_id', $user->id)
            ->where('created_at', '>=', $now->copy()->subDays(self::WEEK_DAYS))
            ->count();

        $lastReport = Report::where('user_id', $user->id)
            ->with(['pattern', 'problem'])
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
                'attempts' => Report::where('user_id', $user->id)->where('pattern_id', $lastReport->pattern_id)->count(),
                'curve' => $lastState ? $this->curveFor($lastState, $now) : null,
            ];
        }

        return response()->json([
            'message' => 'Resumen del usuario obtenido correctamente.',
            'data' => new UserOverviewResource([
                'result_breakdown' => $resultBreakdown,
                'reports_last_7_days' => $reportsLastWeek,
                'average_review_duration' => $averageDuration === null ? null : (float) $averageDuration,
                'strength_breakdown' => $strengthBreakdown,
                'reviews' => $this->reviewCounts($states, $now, $timezone),
                'activity' => $this->activity($user->id, $now, $timezone),
                'review_queue' => $this->reviewQueue($states, $now),
                'last_report' => $lastReport,
                'last_practiced' => $lastPracticed,
            ]),
        ]);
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
    private function reviewQueue(Collection $states, CarbonInterface $now): array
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

    /**
     * Forgetting curve from the last review to a bit past the next review (or today, if later).
     *
     * @return array{desired_retention: float, points: list<array{at: string, retention: float}>}|null
     */
    private function curveFor(PatternState $state, CarbonInterface $now): ?array
    {
        if ($state->stability === null || $state->last_review === null) {
            return null;
        }

        $end = $state->next_review_due && $state->next_review_due->gt($now) ? $state->next_review_due : $now;
        $spanSeconds = max(86400.0, $state->last_review->diffInSeconds($end));
        $until = $state->last_review->copy()->addSeconds((int) round($spanSeconds * (1 + self::CURVE_MARGIN_RATIO)));

        return [
            'desired_retention' => Retrievability::DESIRED_RETENTION,
            'points' => Retrievability::curve($state->stability, $state->last_review, $until),
        ];
    }
}
