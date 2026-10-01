<?php

namespace App\Services\Catalog;

use App\Models\ExternalProblem;
use App\Models\Problem;
use App\Models\Report;
use Illuminate\Support\Facades\DB;

/**
 * Once a judge problem is in the catalog, the reports users filed on it from outside the catalog become
 * reports on the catalog problem, and its row leaves the candidate inbox as approved.
 *
 * The `Problem` model calls this whenever a problem gains a judge identity, so every writer is covered.
 */
final class AdoptExternalReports
{
    /**
     * For a problem that has a judge identity. Its own transaction keeps both writes together when the caller
     * has none (a seeder); inside the caller's transaction it is a savepoint, so it commits or rolls back with
     * the problem.
     */
    public function handle(Problem $problem): void
    {
        DB::transaction(function () use ($problem): void {
            $externalProblem = ExternalProblem::query()
                ->where(['platform' => $problem->platform, 'external_id' => $problem->external_id])
                ->lockForUpdate()
                ->first();

            if ($externalProblem === null) {
                return;
            }

            $externalProblem->update([
                'status' => ExternalProblem::APPROVED,
                'problem_id' => $problem->id,
                'reviewed_at' => now(),
            ]);

            Report::query()
                ->where('external_problem_id', $externalProblem->id)
                ->update(['problem_id' => $problem->id]);
        });
    }
}
