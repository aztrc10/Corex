<?php

namespace App\Services\Fsrs;

use App\Models\PatternState;
use Illuminate\Support\Carbon;

/**
 * The payload sent to the FSRS microservice: how the review went plus the
 * pattern's current memory state (null on the first review of that pattern).
 */
final readonly class FsrsReviewData
{
    public function __construct(
        public string $result,
        public Carbon $reviewedAt,
        public ?int $reviewDurationMs,
        public ?PatternState $state,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'result' => $this->result,
            'reviewed_at' => $this->reviewedAt->toIso8601String(),
            'review_duration_ms' => $this->reviewDurationMs,
            'state' => $this->state ? [
                'state' => $this->state->state,
                'step' => $this->state->step,
                'stability' => $this->state->stability,
                'difficulty' => $this->state->difficulty,
                'due' => $this->state->next_review_due?->toIso8601String(),
                'last_review' => $this->state->last_review?->toIso8601String(),
            ] : null,
        ];
    }
}
