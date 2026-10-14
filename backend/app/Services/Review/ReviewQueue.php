<?php

namespace App\Services\Review;

use App\Models\PatternState;
use App\Services\Fsrs\Retrievability;
use App\Services\Fsrs\ReviewCooldown;
use App\Services\Practice\PracticeProfile;
use App\Services\Practice\ProblemFit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The patterns a user should review right now, each with one problem to practise it on.
 *
 * Only patterns whose next review falls inside the cooldown window are offered, so an attempt
 * made from the queue always moves the schedule; anything further out would be frozen by
 * `ReviewCooldown` and the queue would be promising something it cannot deliver.
 */
final class ReviewQueue
{
    public function __construct(private ProblemFit $fit) {}

    /**
     * @return list<array{state: PatternState, suggested_problem: object|null}>
     */
    public function for(int $userId, CarbonInterface $now, ?PracticeProfile $profile = null): array
    {
        $states = $this->dueStates($userId, $now);

        if ($states->isEmpty()) {
            return [];
        }

        $problems = $this->suggestedProblems($userId, $states->pluck('pattern_id')->all(), $profile);

        return $states
            ->map(fn (PatternState $state): array => [
                'state' => $state,
                'suggested_problem' => $problems[$state->pattern_id] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * Least remembered first: after a few days away, a pattern close to being forgotten comes before a
     * stable one that merely fell due earlier. The id breaks ties so the order stays stable between
     * requests.
     *
     * @return Collection<int, PatternState>
     */
    private function dueStates(int $userId, CarbonInterface $now): Collection
    {
        return PatternState::query()
            ->where('user_id', $userId)
            ->whereNotNull('next_review_due')
            ->where('next_review_due', '<', $now->copy()->addHours(ReviewCooldown::HOURS))
            ->with('pattern')
            ->get()
            ->filter(fn (PatternState $state): bool => $state->pattern !== null)
            ->sortBy(fn (PatternState $state): array => [
                Retrievability::at($state->stability, $state->last_review, $now) ?? 0.0,
                $state->id,
            ])
            ->values();
    }

    /**
     * One problem per pattern, the best fit for the user: never attempted first, then from their judges and
     * closest to their level, then the one they touched longest ago (see `ProblemFit`).
     *
     * Resolved in a single grouped query and reduced in PHP — no window functions, so the same
     * query runs on PostgreSQL and on the SQLite the test suite uses.
     *
     * @param  list<int>  $patternIds
     * @return array<int, object> keyed by pattern id
     */
    private function suggestedProblems(int $userId, array $patternIds, ?PracticeProfile $profile): array
    {
        $candidates = DB::table('pattern_problem as pp')
            ->join('problems as p', 'p.id', '=', 'pp.problem_id')
            // The pattern is part of the join on purpose: a problem can belong to several patterns,
            // so practising it under one must not age it under the others.
            ->leftJoin('reports as r', function ($join) use ($userId): void {
                $join->on('r.problem_id', '=', 'p.id')
                    ->on('r.pattern_id', '=', 'pp.pattern_id')
                    ->where('r.user_id', $userId);
            })
            ->whereIn('pp.pattern_id', $patternIds)
            ->groupBy('pp.pattern_id', 'p.id', 'p.title', 'p.slug', 'p.url', 'p.platform', 'p.difficulty', 'p.rating')
            ->selectRaw('pp.pattern_id, p.id, p.title, p.slug, p.url, p.platform, p.difficulty, p.rating, MAX(r.created_at) as last_attempt')
            ->get();

        return $candidates
            ->groupBy('pattern_id')
            ->map(fn (Collection $group): object => $group->sortBy(fn (object $row): string => $this->fit->key($profile, $row))->first())
            ->all();
    }
}
