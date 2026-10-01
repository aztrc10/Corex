<?php

namespace App\Services\Catalog;

use App\Models\ExternalProblem;
use App\Models\Problem;
use App\Models\Report;
use Illuminate\Support\Facades\DB;

/**
 * The reverse of AdoptExternalReports: once a catalog problem stops being a judge problem (its link changes or
 * it is deleted), that judge problem is outside the catalog again. Its row goes back to the candidate inbox as
 * pending, and the reports the problem had adopted from outside go back outside, so they stay with the judge
 * problem they were filed on and a later approval moves them to the right catalog problem.
 *
 * The `Problem` model calls this before the problem takes another identity, and before it is deleted.
 */
final class ReleaseExternalReports
{
    /**
     * Its own transaction keeps both writes together when the caller has none; inside the caller's transaction
     * it is a savepoint, so it commits or rolls back with the problem.
     */
    public function handle(Problem $problem): void
    {
        DB::transaction(function () use ($problem): void {
            $externalProblemIds = ExternalProblem::query()
                ->where('problem_id', $problem->id)
                ->lockForUpdate()
                ->pluck('id');

            if ($externalProblemIds->isEmpty()) {
                return;
            }

            Report::query()
                ->whereIn('external_problem_id', $externalProblemIds)
                ->where('problem_id', $problem->id)
                ->update(['problem_id' => null]);

            ExternalProblem::query()
                ->whereKey($externalProblemIds)
                ->update(['status' => ExternalProblem::PENDING, 'problem_id' => null, 'reviewed_at' => null]);
        });
    }
}
