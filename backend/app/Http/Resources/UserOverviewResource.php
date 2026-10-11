<?php

namespace App\Http\Resources;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The authenticated user's dashboard, shaped from the figures computed by UserOverview.
 *
 * @property array{
 *     result_breakdown: array{easy_solved: int, solved: int, hinted: int, failed: int},
 *     reports_last_7_days: int,
 *     average_review_duration: float|null,
 *     strength_breakdown: array{building: int, fragile: int, growing: int, solid: int},
 *     reviews: array{pending: int, overdue: int, due_this_week: int},
 *     activity: list<array{date: string, count: int}>,
 *     review_queue: list<array{pattern: Pattern, state: PatternState, retention: float|null}>,
 *     last_report: Report|null,
 *     last_practiced: array{state: PatternState|null, retention: float|null, strength: string|null, attempts: int, curve: array<string, mixed>|null}|null,
 * } $resource
 */
class UserOverviewResource extends JsonResource
{
    public static $wrap = null;

    /**
     * The `@var` tags document each field for Scramble, which cannot infer types from array offsets.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $overview = $this->resource;
        $results = $overview['result_breakdown'];
        $lastReport = $overview['last_report'];
        $lastPracticed = $overview['last_practiced'];

        return [
            'metrics' => [
                /** @var int */
                'total_reports' => array_sum($results),
                /** @var int */
                'reports_last_7_days' => $overview['reports_last_7_days'],
                /** @var int */
                'solved_without_hint' => $results['easy_solved'] + $results['solved'],
                'average_review_duration_ms' => $overview['average_review_duration'] === null
                    ? null
                    : (int) round($overview['average_review_duration']),
            ],
            /** @var array{building: int, fragile: int, growing: int, solid: int} */
            'strength_breakdown' => $overview['strength_breakdown'],
            /** @var array{pending: int, overdue: int, due_this_week: int} */
            'reviews' => $overview['reviews'],
            /** @var array{easy_solved: int, solved: int, hinted: int, failed: int} */
            'result_breakdown' => $results,
            /** @var list<array{date: string, count: int}> */
            'activity' => $overview['activity'],
            /** @var list<array{pattern: array{id: int, pattern_name: string, slug: string, tier: int}, next_review_due: string, retention: float|null}> */
            'review_queue' => array_map(fn (array $item): array => [
                'pattern' => $this->patternSummary($item['pattern']),
                'next_review_due' => $item['state']->next_review_due,
                'retention' => $item['retention'],
            ], $overview['review_queue']),
            'last_practiced' => $lastReport === null || $lastPracticed === null ? null : [
                'pattern' => new PatternResource($lastReport->pattern),
                'state' => $lastPracticed['state'] ? new PatternStateResource($lastPracticed['state']) : null,
                /** @var float|null */
                'retention' => $lastPracticed['retention'],
                /** @var 'building'|'fragile'|'growing'|'solid'|null */
                'strength' => $lastPracticed['strength'],
                /** @var int */
                'attempts' => $lastPracticed['attempts'],
                /** @var array{desired_retention: float, points: list<array{at: string, retention: float}>}|null */
                'curve' => $lastPracticed['curve'],
            ],
            'last_report' => $lastReport ? new ReportResource($lastReport) : null,
            /**
             * Competitive only: each judge whose typed rating looks behind: `solved_above` distinct problems rated
             * `above` or more were solved since the profile was last saved.
             *
             * @var list<array{platform: string, rating: int, above: int, solved_above: int}>
             */
            'rating_check' => $overview['rating_check'] ?? [],
        ];
    }

    /**
     * @return array{id: int, pattern_name: string, slug: string, tier: int}
     */
    private function patternSummary(Pattern $pattern): array
    {
        return [
            'id' => $pattern->id,
            'pattern_name' => $pattern->name,
            'slug' => $pattern->slug,
            'tier' => $pattern->tier,
        ];
    }
}
