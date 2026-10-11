<?php

namespace App\Services\Patterns;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;

final class PatternCatalogSummary
{
    private const WEEK_DAYS = 7;

    /**
     * Review counts over the user's catalog, independent of the list filters: the whole catalog, or the
     * patterns of one goal when `track` is given, up to `maxTier` when the goal has a target (every started pattern
     * counts either way).
     *
     * @return array{total: int, started: int, unpracticed: int, overdue: int, oldest_overdue_due: string|null, due_this_week: int, due_tomorrow: int, average_retention: float|null}
     */
    public function for(int $userId, CarbonInterface $now, string $timezone, ?string $track = null, ?int $maxTier = null): array
    {
        $weekAhead = $now->copy()->addDays(self::WEEK_DAYS);
        $tomorrow = $now->copy()->timezone($timezone)->addDay()->toDateString();

        $total = Pattern::query()->when($track, fn ($query) => $query->forTrack($track, $userId, $maxTier))->count();
        $states = PatternState::where('user_id', $userId)->get();

        $overdue = $states
            ->filter(fn (PatternState $state): bool => $state->next_review_due !== null && $state->next_review_due->lt($now))
            ->sortBy('next_review_due');

        $retentions = $states
            ->map(fn (PatternState $state): ?float => Retrievability::at($state->stability, $state->last_review, $now))
            ->filter(fn (?float $retention): bool => $retention !== null);

        return [
            'total' => $total,
            'started' => $states->count(),
            'unpracticed' => max(0, $total - $states->count()),
            'overdue' => $overdue->count(),
            'oldest_overdue_due' => $overdue->first()?->next_review_due->toJSON(),
            'due_this_week' => $states
                ->filter(fn (PatternState $state): bool => $state->next_review_due !== null
                    && $state->next_review_due->gte($now)
                    && $state->next_review_due->lte($weekAhead))
                ->count(),
            'due_tomorrow' => $states
                ->filter(fn (PatternState $state): bool => $state->next_review_due?->copy()->timezone($timezone)->toDateString() === $tomorrow)
                ->count(),
            'average_retention' => $retentions->isEmpty() ? null : round((float) $retentions->avg(), 4),
        ];
    }
}
