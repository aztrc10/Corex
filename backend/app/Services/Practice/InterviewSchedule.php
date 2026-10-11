<?php

namespace App\Services\Practice;

use App\Models\Pattern;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the reviews of an interview's patterns before the interview. FSRS caps each review at the deadline (the day
 * before the interview), and the reviews that reach the cap are spread over the final week, each on the day with the
 * fewest reviews, so they do not all land on one day. A moved review keeps the date FSRS gave in `natural_due`, and
 * leaving the interview goal puts it back there. Only the due date moves; the memory never does.
 */
final class InterviewSchedule
{
    /**
     * Days the moved reviews are spread over, the deadline included.
     */
    private const SPREAD_DAYS = 7;

    /**
     * The pattern tracks an interview goal practises.
     */
    private const INTERVIEW_TRACKS = ['interview', 'both'];

    /**
     * The cap FSRS applies to this pattern's next review, or null when no interview caps it: outside the interview
     * goal, without a date, past the deadline, or on a pattern only competitive programming practises.
     */
    public function capFor(?PracticeProfile $profile, int $patternId, CarbonInterface $now): ?Carbon
    {
        $deadline = $profile?->reviewDeadline($now);

        if ($deadline === null) {
            return null;
        }

        return Pattern::query()->whereKey($patternId)->whereIn('track', self::INTERVIEW_TRACKS)->exists() ? $deadline : null;
    }

    /**
     * The day of the final week before the deadline with the fewest of the user's reviews (the latest on a tie), at
     * its start in the display timezone. The pattern being reviewed does not count against its own day.
     */
    public function slotFor(User $user, Carbon $deadline, CarbonInterface $now, ?int $exceptPatternId = null): Carbon
    {
        return $this->dayStart($this->leastLoadedDay($this->loadByDay($user, $deadline, $now, $exceptPatternId)));
    }

    /**
     * Moves every interview review scheduled past the deadline into the final week, oldest due first, keeping the
     * date FSRS gave.
     */
    public function apply(User $user, Carbon $deadline, CarbonInterface $now): void
    {
        $load = $this->loadByDay($user, $deadline, $now);

        $states = $user->patternStates()
            ->whereHas('pattern', fn ($pattern) => $pattern->whereIn('track', self::INTERVIEW_TRACKS))
            ->where('next_review_due', '>', $deadline)
            ->orderBy('next_review_due')
            ->orderBy('id')
            ->get();

        foreach ($states as $state) {
            $day = $this->leastLoadedDay($load);
            $load[$day]++;

            $state->forceFill(['natural_due' => $state->next_review_due, 'next_review_due' => $this->dayStart($day)])->save();
        }
    }

    /**
     * Drops an interview date already behind the user and puts the reviews it moved back on their FSRS dates. Not a
     * save by the user, so the rest of the profile, the rating reminder's count included, stays as it was.
     */
    public function release(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->practice = Arr::except($user->practice, 'interview_date');
            $user->save();
            $this->restore($user);
        });
    }

    /**
     * Puts every review an interview moved back on the date FSRS gave. The memory and the history stay as they are.
     */
    public function restore(User $user): void
    {
        $user->patternStates()
            ->whereNotNull('natural_due')
            ->update(['next_review_due' => DB::raw('natural_due'), 'natural_due' => null]);
    }

    /**
     * How many of the user's reviews fall on each day of the window still ahead, keyed by local date, earliest first.
     *
     * @return array<string, int>
     */
    private function loadByDay(User $user, Carbon $deadline, CarbonInterface $now, ?int $exceptPatternId = null): array
    {
        $lastDay = $deadline->copy()->timezone($this->timezone())->startOfDay();
        $load = [];

        for ($offset = self::SPREAD_DAYS - 1; $offset >= 0; $offset--) {
            $day = $lastDay->copy()->subDays($offset);

            if ($day->greaterThan($now)) {
                $load[$day->toDateString()] = 0;
            }
        }

        $user->patternStates()
            ->when($exceptPatternId, fn ($states, int $patternId) => $states->where('pattern_id', '!=', $patternId))
            ->where('next_review_due', '>=', $this->dayStart((string) array_key_first($load)))
            ->where('next_review_due', '<', $lastDay->copy()->addDay()->utc())
            ->pluck('next_review_due')
            ->each(function (mixed $due) use (&$load): void {
                $day = Carbon::parse($due)->timezone($this->timezone())->toDateString();

                if (isset($load[$day])) {
                    $load[$day]++;
                }
            });

        return $load;
    }

    /**
     * @param  array<string, int>  $load
     */
    private function leastLoadedDay(array $load): string
    {
        $best = (string) array_key_first($load);

        foreach ($load as $day => $reviews) {
            if ($reviews <= $load[$best]) {
                $best = (string) $day;
            }
        }

        return $best;
    }

    private function dayStart(string $day): Carbon
    {
        return Carbon::parse($day, $this->timezone())->startOfDay()->utc();
    }

    private function timezone(): string
    {
        return (string) config('app.display_timezone');
    }
}
