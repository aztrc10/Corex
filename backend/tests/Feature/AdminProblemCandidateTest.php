<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Config;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->pattern = Pattern::factory()->create(['name' => 'Greedy']);
    Config::set('app.candidate_min_reporters', 3);
});

/**
 * One report per user on the outside problem, practised under the given pattern.
 *
 * @param  list<User>  $users
 */
function reportOutside(ExternalProblem $externalProblem, array $users, Pattern $pattern, ?string $title = null): void
{
    foreach ($users as $user) {
        Report::factory()->external($externalProblem, $title)->create(['user_id' => $user->id, 'pattern_id' => $pattern->id]);
    }
}

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('keeps the candidate inbox to active admins', function (): void {
    $user = User::factory()->create();
    $candidate = ExternalProblem::factory()->create();

    $this->getJson('/api/admin/problem-candidates')->assertStatus(401);
    $this->actingAs($user)->getJson('/api/admin/problem-candidates')->assertStatus(403);
    $this->actingAs($user)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [])->assertStatus(403);
    $this->actingAs($user)->postJson("/api/admin/problem-candidates/{$candidate->id}/reject")->assertStatus(403);
});

it('answers 404 for a candidate that does not exist', function (string $action): void {
    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/999999/{$action}", [
        'problem_name' => 'To My Critics',
        'pattern_ids' => [$this->pattern->id],
    ])
        ->assertStatus(404)
        ->assertJsonPath('detail', 'El candidato solicitado no existe.');
})->with(['approve', 'reject']);

/*
|--------------------------------------------------------------------------
| Inbox
|--------------------------------------------------------------------------
*/

it('lists a problem once enough distinct verified users reported it, with the pattern votes', function (): void {
    $sorting = Pattern::factory()->create(['name' => 'Sorting']);
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    [$first, $second, $third] = User::factory()->count(3)->create()->all();
    reportOutside($candidate, [$first, $second], $this->pattern, 'To My Critics');
    reportOutside($candidate, [$third], $sorting, 'Critics');
    reportOutside($candidate, [$first], $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonPath('message', 'Candidatos obtenidos correctamente.')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $candidate->id)
        ->assertJsonPath('data.0.platform', 'codeforces')
        ->assertJsonPath('data.0.external_id', '1850A')
        ->assertJsonPath('data.0.url', 'https://codeforces.com/problemset/problem/1850/A')
        ->assertJsonPath('data.0.reporters', 3)
        ->assertJsonPath('data.0.suggested_name', 'To My Critics')
        ->assertJsonPath('data.0.votes.0.pattern.id', $this->pattern->id)
        ->assertJsonPath('data.0.votes.0.votes', 2)
        ->assertJsonPath('data.0.votes.1.pattern.id', $sorting->id)
        ->assertJsonPath('data.0.votes.1.votes', 1);
});

it('counts only distinct, verified and active reporters toward the threshold', function (): void {
    $candidate = ExternalProblem::factory()->create();
    $verified = User::factory()->count(2)->create()->all();
    $unverified = User::factory()->unverified()->create();
    $inactive = User::factory()->create(['is_active' => false]);
    reportOutside($candidate, [...$verified, ...$verified, $unverified, $inactive], $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()->assertJsonCount(0, 'data');

    reportOutside($candidate, [User::factory()->create()], $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reporters', 3);
});

it('never lists a problem nobody counted toward, even with the threshold set below one', function (): void {
    Config::set('app.candidate_min_reporters', 0);
    $counted = ExternalProblem::factory()->create();
    $uncounted = ExternalProblem::factory()->create();
    reportOutside($counted, [User::factory()->create()], $this->pattern);
    reportOutside($uncounted, [User::factory()->unverified()->create()], $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $counted->id);
});

it('orders candidates by reporters and leaves reviewed ones out', function (): void {
    $users = User::factory()->count(4)->create()->all();
    $less = ExternalProblem::factory()->create();
    $more = ExternalProblem::factory()->create();
    $rejected = ExternalProblem::factory()->status(ExternalProblem::REJECTED)->create();
    reportOutside($less, array_slice($users, 0, 3), $this->pattern);
    reportOutside($more, $users, $this->pattern);
    reportOutside($rejected, $users, $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $more->id)
        ->assertJsonPath('data.1.id', $less->id);
});

it('falls back to the judge label when no reporter gave the problem a title', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'leetcode', 'external_id' => 'jump-game-vi']);
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertJsonPath('data.0.suggested_name', 'Jump Game Vi');
});

it('suggests the median of the ratings reporters gave, counting each reporter once', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '2275F']);
    [$first, $second, $third] = User::factory()->count(3)->create()->all();
    $rated = fn (User $user, int $rating, string $when) => Report::factory()->external($candidate)->withProblemRating($rating)
        ->create(['user_id' => $user->id, 'pattern_id' => $this->pattern->id, 'created_at' => $when]);
    $rated($first, 3500, '2026-09-01 10:00:00');
    $rated($first, 2000, '2026-09-02 10:00:00');
    $rated($second, 2200, '2026-09-01 11:00:00');
    reportOutside($candidate, [$third], $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonPath('data.0.suggested_rating', 2100);
});

it('suggests no rating when no reporter gave one', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '2275F']);
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonPath('data.0.suggested_rating', null);
});

/*
|--------------------------------------------------------------------------
| Approve and reject
|--------------------------------------------------------------------------
*/

it('approves a candidate into the catalog and moves every report on it to the new problem', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    $sorting = Pattern::factory()->create();
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);
    reportOutside($candidate, [User::factory()->unverified()->create()], $sorting);

    $response = $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'To My Critics',
        'difficulty' => 'easy',
        'pattern_ids' => [$this->pattern->id],
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Candidato aprobado y agregado al catálogo.')
        ->assertJsonPath('data.problem_name', 'To My Critics')
        ->assertJsonPath('data.slug', 'to-my-critics')
        ->assertJsonPath('data.url', 'https://codeforces.com/problemset/problem/1850/A')
        ->assertJsonPath('data.platform', 'codeforces')
        ->assertJsonPath('data.patterns.0.id', $this->pattern->id);

    $problem = Problem::findOrFail($response->json('data.id'));
    expect($problem->external_id)->toBe('1850A')
        ->and($candidate->fresh()->status)->toBe(ExternalProblem::APPROVED)
        ->and($candidate->fresh()->problem_id)->toBe($problem->id)
        ->and($candidate->fresh()->reviewed_at)->not->toBeNull()
        ->and(Report::where('external_problem_id', $candidate->id)->pluck('problem_id')->unique()->all())->toBe([$problem->id]);

    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')->assertJsonCount(0, 'data');
});

it('approves a candidate with the rating the admin confirms', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '2275F']);
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);

    $response = $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'Hard Problem',
        'difficulty' => 'hard',
        'rating' => 2100,
        'pattern_ids' => [$this->pattern->id],
    ])->assertCreated()->assertJsonPath('data.rating', 2100);

    expect(Problem::findOrFail($response->json('data.id'))->rating)->toBe(2100);
});

it('lists a candidate in every user catalog only once the admin approves it', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);
    $anotherUser = User::factory()->create();

    $this->actingAs($anotherUser)->getJson('/api/user/problems?platform=codeforces')
        ->assertOk()->assertJsonCount(0, 'data');

    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'To My Critics',
        'pattern_ids' => [$this->pattern->id],
    ])->assertCreated();

    $this->actingAs($anotherUser)->getJson('/api/user/problems?platform=codeforces')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'To My Critics')
        ->assertJsonPath('data.0.url', 'https://codeforces.com/problemset/problem/1850/A');
});

it('lets a problem that joins the catalog outside the admin, like a seeder, take over its candidate', function (): void {
    $candidate = ExternalProblem::factory()->create(['platform' => 'cses', 'external_id' => '1640']);
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);

    $problem = Problem::create(['title' => 'Sum of Two Values', 'url' => 'https://cses.fi/problemset/task/1640/']);

    expect($candidate->fresh()->status)->toBe(ExternalProblem::APPROVED)
        ->and($candidate->fresh()->problem_id)->toBe($problem->id)
        ->and(Report::where('external_problem_id', $candidate->id)->pluck('problem_id')->unique()->all())->toBe([$problem->id]);
    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')->assertJsonCount(0, 'data');

    // Approving it after that is a clear "already reviewed", not a clash on the catalog's unique link.
    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'Sum of Two Values II',
        'pattern_ids' => [$this->pattern->id],
    ])->assertStatus(409)->assertJsonPath('type', 'https://corex.app/problems/candidate-already-reviewed');
});

it('rejects a candidate for good and keeps the reports as history', function (): void {
    $candidate = ExternalProblem::factory()->create();
    reportOutside($candidate, User::factory()->count(3)->create()->all(), $this->pattern);

    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/reject")
        ->assertOk()
        ->assertExactJson(['message' => 'Candidato rechazado.']);

    expect($candidate->fresh()->status)->toBe(ExternalProblem::REJECTED)
        ->and(Report::where('external_problem_id', $candidate->id)->count())->toBe(3);
    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')->assertJsonCount(0, 'data');
});

it('answers 409 when the candidate was already reviewed', function (string $status, string $action): void {
    $candidate = ExternalProblem::factory()->status($status)->create();

    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/{$action}", [
        'problem_name' => 'To My Critics',
        'pattern_ids' => [$this->pattern->id],
    ])
        ->assertStatus(409)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://corex.app/problems/candidate-already-reviewed')
        ->assertJsonPath('detail', 'Este candidato ya fue aprobado o rechazado.');

    expect($candidate->fresh()->status)->toBe($status);
    $this->assertDatabaseCount('problems', 0);
})->with([
    'approve an approved one' => [ExternalProblem::APPROVED, 'approve'],
    'approve a rejected one' => [ExternalProblem::REJECTED, 'approve'],
    'reject an approved one' => [ExternalProblem::APPROVED, 'reject'],
    'reject a rejected one' => [ExternalProblem::REJECTED, 'reject'],
]);

it('validates the catalog data of an approval', function (array $payload, string $field): void {
    Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);
    $candidate = ExternalProblem::factory()->create();

    $this->actingAs($this->admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'To My Critics',
        'pattern_ids' => [$this->pattern->id],
        ...$payload,
    ])->assertStatus(422)->assertJsonValidationErrors([$field]);

    expect($candidate->fresh()->status)->toBe(ExternalProblem::PENDING);
})->with([
    'no title' => [['problem_name' => ''], 'problem_name'],
    'taken title' => [['problem_name' => 'Two Sum'], 'problem_name'],
    'no patterns' => [['pattern_ids' => []], 'pattern_ids'],
    'unknown pattern' => [['pattern_ids' => [999999]], 'pattern_ids.0'],
    'bad difficulty' => [['difficulty' => 'trivial'], 'difficulty'],
]);
