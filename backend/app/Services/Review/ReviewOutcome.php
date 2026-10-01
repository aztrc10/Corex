<?php

namespace App\Services\Review;

use App\Models\PatternState;
use App\Services\Fsrs\ReviewFeedback;

/**
 * What recording a review produced: the pattern's memory state after it and the feedback to show.
 */
final readonly class ReviewOutcome
{
    public function __construct(
        public PatternState $state,
        public ReviewFeedback $feedback,
        public bool $cooldownActive,
        public ?int $cooldownRemainingHours,
        public ?float $retentionOnArrival,
    ) {}
}
