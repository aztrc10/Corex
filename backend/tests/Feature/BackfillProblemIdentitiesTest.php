<?php

use App\Models\ExternalProblem;
use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs the backfill migration on rows written straight to the table, as problems saved before the model
 * derived the identity were.
 */
function backfillProblemIdentities(): void
{
    (require database_path('migrations/2026_09_30_030536_backfill_problem_identities.php'))->up();
}

/**
 * A problem row that bypasses the model, so it has a link but no identity.
 */
function legacyProblem(string $slug, ?string $url): int
{
    return DB::table('problems')->insertGetId(['title' => $slug, 'slug' => $slug, 'url' => $url]);
}

it('fills the identity of every problem saved with a link but none', function (): void {
    $leetCode = legacyProblem('two-sum', 'https://leetcode.com/problems/two-sum/description/');
    $kattis = legacyProblem('hello', 'https://open.kattis.com/problems/hello');
    $noLink = legacyProblem('book-exercise', null);

    backfillProblemIdentities();

    $this->assertDatabaseHas('problems', ['id' => $leetCode, 'platform' => 'leetcode', 'external_id' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/']);
    $this->assertDatabaseHas('problems', ['id' => $kattis, 'platform' => 'other', 'external_id' => null, 'url' => 'https://open.kattis.com/problems/hello']);
    $this->assertDatabaseHas('problems', ['id' => $noLink, 'platform' => null, 'external_id' => null, 'url' => null]);
});

it('skips a problem whose judge identity another problem already holds, and logs it', function (): void {
    Log::spy();
    $first = legacyProblem('two-sum', 'https://leetcode.com/problems/two-sum/');
    $duplicate = legacyProblem('two-sum-copy', 'https://www.leetcode.com/problems/two-sum/description/');

    backfillProblemIdentities();

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context === [
        'problem_id' => $duplicate,
        'identity' => 'leetcode:two-sum',
        'held_by_problem_id' => $first,
    ]);

    $this->assertDatabaseHas('problems', ['id' => $first, 'platform' => 'leetcode', 'external_id' => 'two-sum']);
    $this->assertDatabaseHas('problems', ['id' => $duplicate, 'platform' => null, 'external_id' => null, 'url' => 'https://www.leetcode.com/problems/two-sum/description/']);
});

it('approves the outside problem with that identity and moves its reports to the catalog problem', function (): void {
    $this->travelTo('2026-09-29 12:00:00');
    $problem = legacyProblem('two-sum', 'https://leetcode.com/problems/two-sum/');
    $externalProblem = ExternalProblem::factory()->create(['platform' => 'leetcode', 'external_id' => 'two-sum']);
    Report::factory()->external($externalProblem)->count(2)->create();

    backfillProblemIdentities();

    $this->assertDatabaseHas('external_problems', [
        'id' => $externalProblem->id,
        'status' => ExternalProblem::APPROVED,
        'problem_id' => $problem,
        'reviewed_at' => '2026-09-29 12:00:00',
    ]);
    expect(Report::where('external_problem_id', $externalProblem->id)->pluck('problem_id')->all())->toBe([$problem, $problem]);
});

it('changes nothing when it runs again', function (): void {
    legacyProblem('two-sum', 'https://leetcode.com/problems/two-sum/description/');
    legacyProblem('two-sum-copy', 'https://leetcode.com/problems/two-sum/');
    legacyProblem('hello', 'https://open.kattis.com/problems/hello');
    $externalProblem = ExternalProblem::factory()->create(['platform' => 'leetcode', 'external_id' => 'two-sum']);
    Report::factory()->external($externalProblem)->count(2)->create();
    $snapshot = fn (): array => collect(['problems', 'external_problems', 'reports'])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->orderBy('id')->get()->all()])
        ->all();
    backfillProblemIdentities();
    $afterFirstRun = $snapshot();
    $this->travel(1)->hours();

    backfillProblemIdentities();

    expect($snapshot())->toEqual($afterFirstRun);
});
