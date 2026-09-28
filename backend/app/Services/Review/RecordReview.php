<?php

namespace App\Services\Review;

use App\Models\User;
use App\Services\Fsrs\FsrsClient;
use App\Services\Fsrs\FsrsReviewData;
use App\Services\Fsrs\FsrsServiceException;
use App\Services\Fsrs\ReviewCooldown;
use App\Services\Fsrs\ReviewFeedback;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Records a user's attempt on a problem and moves the memory state of the pattern it practised.
 *
 * FSRS is called before anything is written, so an outage saves nothing. A pattern already scheduled
 * far out is frozen: the attempt is kept, but FSRS does not run (ReviewCooldown).
 */
final class RecordReview
{
    /**
     * Extra seconds the lock outlives its wait, covering the database writes after the FSRS call.
     */
    private const LOCK_MARGIN_SECONDS = 5;

    public function __construct(private FsrsClient $fsrs) {}

    /**
     * Reports on the same pattern are serialized: each one computes FSRS from the state the previous one
     * committed, or the later write would silently discard the earlier review.
     *
     * @param  array{problem_id: int|string, pattern_id: int|string, result: string, review_duration?: int|string|null}  $data
     *
     * @throws FsrsServiceException when the FSRS service is unavailable; nothing is saved.
     * @throws LockTimeoutException when another report on the same pattern is still being recorded.
     */
    public function handle(User $user, array $data): ReviewOutcome
    {
        // The `integer` rule also accepts "+3" or " 3"; one pattern must always map to one lock key.
        $data['pattern_id'] = (int) $data['pattern_id'];
        $data['problem_id'] = (int) $data['problem_id'];
        $waitSeconds = (int) config('services.fsrs.timeout') + 1;

        return Cache::lock("pattern-review:{$user->id}:{$data['pattern_id']}", $waitSeconds + self::LOCK_MARGIN_SECONDS)
            ->block($waitSeconds, fn (): ReviewOutcome => $this->record($user, $data));
    }

    /**
     * @param  array{problem_id: int, pattern_id: int, result: string, review_duration?: int|string|null}  $data
     *
     * @throws FsrsServiceException
     */
    private function record(User $user, array $data): ReviewOutcome
    {
        $now = now();
        $timezone = (string) config('app.display_timezone');
        $state = $user->patternStates()->where('pattern_id', $data['pattern_id'])->first();

        // Freeze only patterns already scheduled far out; near-due or overdue reviews run normally.
        if (ReviewCooldown::isActive($state?->next_review_due, $now)) {
            $this->storeReport($user, $data);

            return new ReviewOutcome(
                state: $state,
                feedback: ReviewFeedback::cooldown($state->state, $state->stability, $state->next_review_due, $timezone),
                cooldownActive: true,
                cooldownRemainingHours: ReviewCooldown::remainingHours($state->next_review_due, $now),
                retentionOnArrival: null,
            );
        }

        $result = $this->fsrs->review(new FsrsReviewData(
            result: $data['result'],
            reviewedAt: $now,
            reviewDurationMs: $data['review_duration'] ?? null,
            state: $state,
        ));

        $updatedState = DB::transaction(function () use ($user, $data, $result) {
            $this->storeReport($user, $data);

            return $user->patternStates()->updateOrCreate(
                ['pattern_id' => $data['pattern_id']],
                [
                    'state' => $result->state,
                    'step' => $result->step,
                    'stability' => $result->stability,
                    'difficulty' => $result->difficulty,
                    'last_review' => $result->lastReview,
                    'next_review_due' => $result->nextReviewDue,
                    'retrievability' => $result->retrievability,
                ],
            );
        });

        return new ReviewOutcome(
            state: $updatedState,
            feedback: ReviewFeedback::for($state?->stability, $data['result'], $result, $timezone),
            cooldownActive: false,
            cooldownRemainingHours: null,
            retentionOnArrival: $result->retrievabilityBefore,
        );
    }

    /**
     * @param  array{problem_id: int, pattern_id: int, result: string, review_duration?: int|string|null}  $data
     */
    private function storeReport(User $user, array $data): void
    {
        $user->reports()->create([
            'problem_id' => $data['problem_id'],
            'pattern_id' => $data['pattern_id'],
            'result' => $data['result'],
            'review_duration' => $data['review_duration'] ?? null,
        ]);
    }
}
