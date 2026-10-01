<?php

namespace App\Services\Catalog;

use App\Exceptions\CandidateAlreadyReviewedException;
use App\Models\ExternalProblem;
use Illuminate\Support\Facades\DB;

/**
 * Takes a candidate out of the inbox for good. Its reports stay as their authors' history.
 */
final class RejectProblemCandidate
{
    /**
     * @throws CandidateAlreadyReviewedException when the candidate was approved or rejected meanwhile.
     */
    public function handle(ExternalProblem $candidate): void
    {
        DB::transaction(function () use ($candidate): void {
            $candidate = ExternalProblem::query()->lockForUpdate()->findOrFail($candidate->id);

            if (! $candidate->isPending()) {
                throw new CandidateAlreadyReviewedException;
            }

            $candidate->update(['status' => ExternalProblem::REJECTED, 'reviewed_at' => now()]);
        });
    }
}
