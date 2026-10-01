<?php

namespace App\Services\Catalog;

use App\Exceptions\CandidateAlreadyReviewedException;
use App\Models\ExternalProblem;
use App\Models\Problem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Brings a candidate into the catalog: a problem with the judge's rebuilt link, linked to the chosen patterns.
 * The model derives the same identity from the link and, with it, takes over every report filed on the
 * candidate and marks it approved.
 */
final class ApproveProblemCandidate
{
    /**
     * @param  array{title?: string, description?: string|null, difficulty?: string|null}  $attributes
     * @param  list<int>  $patternIds
     *
     * @throws CandidateAlreadyReviewedException when the candidate was approved or rejected meanwhile.
     * @throws UniqueConstraintViolationException when the title's slug was taken meanwhile.
     */
    public function handle(ExternalProblem $candidate, array $attributes, array $patternIds): Problem
    {
        return DB::transaction(function () use ($candidate, $attributes, $patternIds): Problem {
            $candidate = ExternalProblem::query()->lockForUpdate()->findOrFail($candidate->id);

            if (! $candidate->isPending()) {
                throw new CandidateAlreadyReviewedException;
            }

            $problem = Problem::create([...$attributes, 'url' => $candidate->identity()->url()]);
            $problem->patterns()->sync($patternIds);

            return $problem;
        });
    }
}
