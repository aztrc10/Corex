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
        public ?Carbon $naturalDue = null,
    ) {}

    /**
     * The same result scheduled on another date, keeping the date FSRS gave.
     */
    public function withNextReviewDue(Carbon $nextReviewDue): self
    {
        return new self(
            $this->state,
            $this->step,
            $this->stability,
            $this->difficulty,
            $nextReviewDue,
            $this->lastReview,
            $this->retrievability,
            $this->retrievabilityBefore,
            $this->naturalDue,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * Build the DTO from the service's JSON, refusing any body outside the documented contract so an
     * unusable response fails closed like an outage instead of crashing.
     *
     * @throws FsrsServiceException
     */
    public static function fromResponse(mixed $data): self
    {
        if (! self::isValidPayload($data)) {
            throw new FsrsServiceException('The FSRS service returned an unexpected response.');
        }

        return new self(
            state: $data['state'],
            step: $data['step'] ?? null,
            stability: (float) $data['stability'],
            difficulty: (float) $data['difficulty'],
            nextReviewDue: Carbon::parse($data['next_review_due']),
            lastReview: isset($data['last_review']) ? Carbon::parse($data['last_review']) : null,
            retrievability: (float) $data['retrievability'],
            retrievabilityBefore: isset($data['retrievability_before']) ? (float) $data['retrievability_before'] : null,
            naturalDue: isset($data['natural_due']) ? Carbon::parse($data['natural_due']) : null,
        );
    }

    private static function isValidPayload(mixed $data): bool
    {
        if (! is_array($data) || ! in_array($data['state'] ?? null, ['learning', 'review', 'relearning'], true)) {
            return false;
        }

        foreach (['stability', 'difficulty', 'retrievability'] as $key) {
            if (! isset($data[$key]) || ! is_numeric($data[$key]) || ! is_finite((float) $data[$key])) {
                return false;
            }
        }

        if (isset($data['step']) && ! is_int($data['step'])) {
            return false;
        }

        if (isset($data['natural_due']) && (! is_string($data['natural_due']) || strtotime($data['natural_due']) === false)) {
            return false;
        }

        return is_string($data['next_review_due'] ?? null) && strtotime($data['next_review_due']) !== false;
    }
}
