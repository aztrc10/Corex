<?php

use App\Services\Catalog\ProblemIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        // Problems saved before the model derived the judge identity from the link (the seeded catalog among
        // them) have none, so a report pasting their link was treated as outside the catalog. Same derivation
        // as the model, with the query builder only so this stays valid if the models change.
        DB::table('problems')
            ->whereNotNull('url')
            ->whereNull('platform')
            ->chunkById(100, function ($problems): void {
                foreach ($problems as $problem) {
                    $this->deriveIdentity($problem);
                }
            });
    }

    public function down(): void
    {
        // Irreversible on purpose: it cannot tell the identities it filled from the ones saved since.
    }

    private function deriveIdentity(object $problem): void
    {
        $identity = ProblemIdentity::fromUrl($problem->url);

        if ($identity === null) {
            DB::table('problems')->where('id', $problem->id)->update(['platform' => 'other']);

            return;
        }

        // A judge problem is in the catalog once: a second row with the same link keeps no identity, and is
        // logged so an admin can merge or fix it.
        $holder = DB::table('problems')
            ->where($identity->attributes())
            ->where('id', '!=', $problem->id)
            ->value('id');

        if ($holder !== null) {
            Log::warning('Problem identity backfill skipped a duplicate judge problem.', [
                'problem_id' => $problem->id,
                'identity' => "{$identity->platform->value}:{$identity->externalId}",
                'held_by_problem_id' => $holder,
            ]);

            return;
        }

        DB::table('problems')
            ->where('id', $problem->id)
            ->update([...$identity->attributes(), 'url' => $identity->url()]);

        $this->adoptExternalReports($problem->id, $identity);
    }

    /**
     * What AdoptExternalReports does once a judge problem is in the catalog, inline so this migration does
     * not depend on application services: its outside row is approved and its reports move to the problem.
     */
    private function adoptExternalReports(int $problemId, ProblemIdentity $identity): void
    {
        $externalProblemId = DB::table('external_problems')->where($identity->attributes())->value('id');

        if ($externalProblemId === null) {
            return;
        }

        DB::table('external_problems')->where('id', $externalProblemId)->update([
            'status' => 'approved',
            'problem_id' => $problemId,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reports')->where('external_problem_id', $externalProblemId)->update(['problem_id' => $problemId]);
    }
};
