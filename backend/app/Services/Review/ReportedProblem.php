<?php

namespace App\Services\Review;

use App\Services\Catalog\ProblemIdentity;

/**
 * The problem a report names: a catalog problem, a recognized judge problem outside the catalog (with the
 * user's optional title and, on a judge that rates problems, its rating), or only a title the user typed.
 */
final readonly class ReportedProblem
{
    private function __construct(
        public ?int $problemId = null,
        public ?ProblemIdentity $identity = null,
        public ?string $title = null,
        public ?int $rating = null,
    ) {}

    public static function catalog(int $problemId): self
    {
        return new self(problemId: $problemId);
    }

    public static function external(ProblemIdentity $identity, ?string $title, ?int $rating = null): self
    {
        return new self(identity: $identity, title: $title, rating: $rating);
    }

    public static function custom(string $title): self
    {
        return new self(title: $title);
    }
}
