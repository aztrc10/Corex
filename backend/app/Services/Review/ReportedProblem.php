<?php

namespace App\Services\Review;

use App\Services\Catalog\ProblemIdentity;

/**
 * The problem a report names: a catalog problem, a recognized judge problem outside the catalog (with the
 * user's optional title), or only a title the user typed.
 */
final readonly class ReportedProblem
{
    private function __construct(
        public ?int $problemId = null,
        public ?ProblemIdentity $identity = null,
        public ?string $title = null,
    ) {}

    public static function catalog(int $problemId): self
    {
        return new self(problemId: $problemId);
    }

    public static function external(ProblemIdentity $identity, ?string $title): self
    {
        return new self(identity: $identity, title: $title);
    }

    public static function custom(string $title): self
    {
        return new self(title: $title);
    }
}
