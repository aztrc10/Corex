<?php

namespace App\Services\Fsrs;

use Illuminate\Support\Carbon;

/**
 * The new memory state returned by the FSRS microservice, ready to be persisted
 * into pattern_states.
 */
final readonly class FsrsResultData
{
    public function __construct(
        public string $state,
        public ?int $step,
        public float $stability,
        public float $difficulty,
        public Carbon $nextReviewDue,
        public ?Carbon $lastReview,
        public float $retrievability,
        public ?float $retrievabilityBefore,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromResponse(array $data): self
    {
        return new self(
            state: $data['state'],
            step: $data['step'],
            stability: (float) $data['stability'],
            difficulty: (float) $data['difficulty'],
            nextReviewDue: Carbon::parse($data['next_review_due']),
            lastReview: isset($data['last_review']) ? Carbon::parse($data['last_review']) : null,
            retrievability: (float) $data['retrievability'],
            retrievabilityBefore: isset($data['retrievability_before']) ? (float) $data['retrievability_before'] : null,
        );
    }
}
