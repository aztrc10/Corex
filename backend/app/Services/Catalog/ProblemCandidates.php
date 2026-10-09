<?php

namespace App\Services\Catalog;

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The candidate inbox: judge problems outside the catalog that enough distinct users reported. Only verified,
 * active accounts count, once each, so a burst of throwaway accounts cannot push a problem in; the admin still
 * decides.
 */
final class ProblemCandidates
{
    private const PER_PAGE = 20;

    /**
     * @return LengthAwarePaginator<int, array{
     *     candidate: ExternalProblem,
     *     reporters: int,
     *     suggested_name: string,
     *     suggested_rating: int|null,
     *     votes: list<array{pattern: Pattern, votes: int}>,
     *     first_reported_at: Carbon,
     *     last_reported_at: Carbon
     * }>
     */
    public function paginate(): LengthAwarePaginator
    {
        $reporters = $this->countingReports()
            ->selectRaw('count(distinct reports.user_id)')
            ->whereColumn('reports.external_problem_id', 'external_problems.id');

        // At least one counted reporter, whatever the setting: a candidate nobody counted toward has no
        // votes and no report dates to show.
        $page = ExternalProblem::query()
            ->pending()
            ->select('external_problems.*')
            ->selectSub($reporters, 'reporters')
            ->where($reporters, '>=', max(1, (int) config('app.candidate_min_reporters')))
            ->orderByDesc('reporters')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        $ids = $page->getCollection()->pluck('id');
        $votes = $this->votes($ids);
        $titles = $this->mostUsedTitles($ids);
        $ratings = $this->suggestedRatings($ids);
        $dates = $this->countingReports()
            ->whereIn('reports.external_problem_id', $ids)
            ->groupBy('reports.external_problem_id')
            ->selectRaw('reports.external_problem_id, min(reports.created_at) as first_at, max(reports.created_at) as last_at')
            ->get()
            ->keyBy('external_problem_id');

        return $page->through(fn (ExternalProblem $candidate): array => [
            'candidate' => $candidate,
            'reporters' => (int) $candidate->getAttribute('reporters'),
            'suggested_name' => $titles[$candidate->id] ?? $candidate->identity()->label(),
            'suggested_rating' => $ratings[$candidate->id] ?? null,
            'votes' => $votes[$candidate->id] ?? [],
            'first_reported_at' => Carbon::parse($dates[$candidate->id]->getAttribute('first_at')),
            'last_reported_at' => Carbon::parse($dates[$candidate->id]->getAttribute('last_at')),
        ]);
    }

    /**
     * Reports whose author counts toward a candidate: a verified, active account.
     *
     * @return Builder<Report>
     */
    private function countingReports(): Builder
    {
        return Report::query()
            ->join('users', 'users.id', '=', 'reports.user_id')
            ->whereNotNull('users.email_verified_at')
            ->where('users.is_active', true);
    }

    /**
     * How many distinct users practised each candidate under each pattern, most voted first.
     *
     * @param  Collection<int, int>  $ids
     * @return array<int, list<array{pattern: Pattern, votes: int}>>
     */
    private function votes(Collection $ids): array
    {
        $rows = $this->countingReports()
            ->whereIn('reports.external_problem_id', $ids)
            ->groupBy('reports.external_problem_id', 'reports.pattern_id')
            ->selectRaw('reports.external_problem_id, reports.pattern_id, count(distinct reports.user_id) as votes')
            ->get();

        $patterns = Pattern::query()->whereKey($rows->pluck('pattern_id')->unique())->get()->keyBy('id');

        return $rows
            ->groupBy('external_problem_id')
            ->map(fn (Collection $group): array => $group
                ->map(fn (Report $row): array => ['pattern' => $patterns[$row->pattern_id], 'votes' => (int) $row->getAttribute('votes')])
                ->sortBy([['votes', 'desc'], fn (array $a, array $b): int => $a['pattern']->name <=> $b['pattern']->name])
                ->values()
                ->all())
            ->all();
    }

    /**
     * The median of the ratings reporters gave each candidate, counting only each reporter's latest one, so
     * one account repeating a value cannot tip it. The admin starts from it and confirms it.
     *
     * @param  Collection<int, int>  $ids
     * @return array<int, int>
     */
    private function suggestedRatings(Collection $ids): array
    {
        return $this->countingReports()
            ->whereIn('reports.external_problem_id', $ids)
            ->whereNotNull('reports.problem_rating')
            ->orderBy('reports.created_at')
            ->orderBy('reports.id')
            ->get(['reports.external_problem_id', 'reports.user_id', 'reports.problem_rating'])
            ->groupBy('external_problem_id')
            ->map(function (Collection $group): int {
                $ratings = $group->keyBy('user_id')->pluck('problem_rating')->map(fn (mixed $rating): int => (int) $rating)->sort()->values();
                $middle = intdiv($ratings->count(), 2);

                return $ratings->count() % 2 === 1
                    ? $ratings[$middle]
                    : (int) round(($ratings[$middle - 1] + $ratings[$middle]) / 2);
            })
            ->all();
    }

    /**
     * The title reporters gave each candidate most often, as the name the admin starts from.
     *
     * @param  Collection<int, int>  $ids
     * @return array<int, string>
     */
    private function mostUsedTitles(Collection $ids): array
    {
        return $this->countingReports()
            ->whereIn('reports.external_problem_id', $ids)
            ->whereNotNull('reports.problem_title')
            ->groupBy('reports.external_problem_id', 'reports.problem_title')
            ->selectRaw('reports.external_problem_id, reports.problem_title, count(distinct reports.user_id) as uses')
            ->get()
            ->groupBy('external_problem_id')
            ->map(fn (Collection $group): string => $group->sortBy([['uses', 'desc'], ['problem_title', 'asc']])->first()->problem_title)
            ->all();
    }
}
