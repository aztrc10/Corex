<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Http;

// Postgres aborts a transaction on a failed statement, so the unique-violation fallback of createOrFirst only
// works inside the report transaction because it runs in a savepoint. SQLite would not catch its absence.
it('files a report on a judge problem another user already reported, inside the report transaction', function (): void {
    Http::fake(['*/review' => Http::response([
        'state' => 'review',
        'step' => null,
        'stability' => 12.4,
        'difficulty' => 6.7,
        'next_review_due' => '2026-09-18T10:00:00Z',
        'last_review' => '2026-09-06T10:00:00Z',
        'retrievability' => 1.0,
        'retrievability_before' => null,
    ])]);
    $existing = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/contest/1850/problem/A',
        'pattern_id' => Pattern::factory()->create()->id,
        'result' => 'solved',
    ])->assertCreated();

    expect(ExternalProblem::sole()->id)->toBe($existing->id)
        ->and(Report::sole()->external_problem_id)->toBe($existing->id);
});
