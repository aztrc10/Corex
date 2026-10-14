<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\ProblemPlatform;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Create a user plus a pattern that actually contains the given problem.
 *
 * @return array{0: User, 1: Pattern, 2: Problem}
 */
function reportFixtures(): array
{
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    return [$user, $pattern, $problem];
}

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated reports', function (): void {
    $this->postJson('/api/user/reports', [])->assertStatus(401);
});

/*
|--------------------------------------------------------------------------
| Happy path
|--------------------------------------------------------------------------
*/

it('creates the first pattern state on a first report', function (): void {
    // A real first review has no prior memory, so the service reports it as null.
    Http::fake(['*/review' => Http::response(fsrsResponse(['retrievability_before' => null]))]);
    [$user, $pattern, $problem] = reportFixtures();

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 45000,
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'pattern_id', 'state', 'next_review_due'],
            'meta' => ['schedule_advanced', 'strength', 'retention_on_arrival', 'next_review_due'],
        ])
        ->assertJsonPath('data.pattern_id', $pattern->id)
        ->assertJsonPath('data.state', 'review')
        ->assertJsonPath('meta.schedule_advanced', true)         // first review always counts
        ->assertJsonPath('meta.retention_on_arrival', null);     // no prior memory
    expect($response->json('message'))->toContain('Primer repaso');

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 45000,
    ]);
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    // First report sends no prior state to the service.
    Http::assertSent(fn ($request) => $request['state'] === null);
});

it('updates the existing pattern state and forwards it on a second report', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.schedule_advanced', true)          // 4.9 -> 30.0, the schedule advanced
        ->assertJsonPath('meta.retention_on_arrival', 0.87);

    // The state was updated with the value the service returned...
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'stability' => 30.0,
    ]);
    // ...and there is still only one row for this (user, pattern): updateOrCreate, not a duplicate.
    expect(PatternState::where('user_id', $user->id)->where('pattern_id', $pattern->id)->count())->toBe(1);

    // The previous state must travel to the service (not null).
    Http::assertSent(fn ($request) => $request['state'] !== null && $request['state']['stability'] === 4.9);
});

it('reports that the schedule did not advance on a same-day repeat', function (): void {
    // The service returns the SAME stability as before (no growth), like an immediate re-review.
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 4.9]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
    ]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201)->assertJsonPath('meta.schedule_advanced', false);

    expect($response->json('message'))->toContain('Practicar más problemas');
});

it('warns that a fragile pattern still needs prompt review even when it advanced', function (): void {
    // Stability grew (4.0 -> 4.4) but is still below the "growing" threshold.
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 4.4]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.0,
    ]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.schedule_advanced', true)
        ->assertJsonPath('meta.strength', 'fragile');

    expect($response->json('message'))->toContain('todavía está frágil');
});

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

it('validates the report payload', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [])
        ->assertStatus(422)->assertJsonValidationErrors(['problem_id', 'pattern_id', 'result']);

    [$user2, $pattern, $problem] = reportFixtures();
    $this->actingAs($user2)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'cheated',
    ])->assertStatus(422)->assertJsonValidationErrors(['result']);

    $this->actingAs($user2)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 60_000_000,
    ])->assertStatus(422)->assertJsonValidationErrors(['review_duration']);
    Http::assertNothingSent();
});

it('rejects a problem that does not belong to the pattern', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $unlinkedProblem = Problem::factory()->create(); // never attached to the pattern

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $unlinkedProblem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_id']);

    $this->assertDatabaseCount('reports', 0);
});

it('ignores a spoofed user_id and uses the token owner', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();
    $other = User::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'user_id' => $other->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);

    $this->assertDatabaseHas('reports', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    $this->assertDatabaseMissing('reports', ['user_id' => $other->id]);
});

/*
|--------------------------------------------------------------------------
| Problems outside the catalog
|--------------------------------------------------------------------------
*/

it('records a judge problem outside the catalog under any pattern and moves that pattern', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/contest/1850/problem/a?locale=es',
        'problem_title' => 'To My Critics',
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201)->assertJsonPath('data.pattern_id', $pattern->id);

    $externalProblem = ExternalProblem::sole();
    expect($externalProblem->platform)->toBe(ProblemPlatform::Codeforces)
        ->and($externalProblem->external_id)->toBe('1850A')
        ->and($externalProblem->status)->toBe(ExternalProblem::PENDING);
    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => null,
        'external_problem_id' => $externalProblem->id,
        'problem_title' => 'To My Critics',
    ]);
    $this->assertDatabaseHas('pattern_states', ['user_id' => $user->id, 'pattern_id' => $pattern->id]);
    Http::assertSentCount(1);
});

it('keeps the rating a reporter gives a Codeforces problem outside the catalog', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/problemset/problem/2275/F',
        'problem_rating' => 2100,
        'pattern_id' => $pattern->id,
        'result' => 'hinted',
    ])->assertCreated();

    $this->assertDatabaseHas('reports', ['user_id' => $user->id, 'problem_rating' => 2100]);
});

it('rejects a rating on a judge that does not rate its problems with 422', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://leetcode.com/problems/jump-game-vi/',
        'problem_rating' => 1900,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['problem_rating' => 'Solo los problemas de Codeforces o AtCoder llevan rating.']);

    $this->assertDatabaseCount('reports', 0);
    Http::assertNothingSent();
});

it('rejects a reported rating outside 0 to 4000 with 422', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/problemset/problem/2275/F',
        'problem_rating' => 5000,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['problem_rating' => 'El rating debe ser un número entre 0 y 4000.']);

    $this->assertDatabaseCount('reports', 0);
});

it('drops the rating a reporter gives a problem that is already in the catalog', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern] = reportFixtures();
    $problem = Problem::factory()->fromJudge(ProblemPlatform::Codeforces, '13E')->rated(2700)->create();
    $pattern->problems()->attach($problem);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/problemset/problem/13/E',
        'problem_rating' => 1500,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    $this->assertDatabaseHas('reports', ['problem_id' => $problem->id, 'problem_rating' => null]);
    expect($problem->fresh()->rating)->toBe(2700);
});

it('files every spelling of the same judge problem under one row', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $pattern = Pattern::factory()->create();

    foreach (['https://codeforces.com/problemset/problem/1850/A', 'codeforces.com/contest/1850/problem/A/'] as $url) {
        $this->actingAs(User::factory()->create())->postJson('/api/user/reports', [
            'problem_url' => $url,
            'pattern_id' => $pattern->id,
            'result' => 'solved',
        ])->assertStatus(201);
    }

    expect(ExternalProblem::count())->toBe(1)
        ->and(Report::where('external_problem_id', ExternalProblem::sole()->id)->count())->toBe(2);
});

it('files a report on a link its catalog problem no longer has outside the catalog', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern] = reportFixtures();
    // Reported from outside first, so the problem adopted it on entering the catalog.
    $externalProblem = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    Report::factory()->external($externalProblem)->create(['pattern_id' => $pattern->id]);
    $problem = Problem::factory()->create(['url' => 'https://codeforces.com/problemset/problem/1850/A']);
    $pattern->problems()->attach($problem);
    $this->actingAs(User::factory()->admin()->create())->patchJson("/api/admin/problems/{$problem->id}", [
        'url' => 'https://codeforces.com/problemset/problem/1851/B',
    ])->assertOk();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/problemset/problem/1850/A',
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'problem_id' => null,
        'external_problem_id' => $externalProblem->id,
    ]);
});

it('records a problem named only by its title without proposing it to the catalog', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_title' => 'Ejercicio 3 del libro',
        'pattern_id' => $pattern->id,
        'result' => 'hinted',
    ])->assertStatus(201);

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'problem_id' => null,
        'external_problem_id' => null,
        'problem_title' => 'Ejercicio 3 del libro',
    ]);
    $this->assertDatabaseCount('external_problems', 0);
});

it('treats a link to a catalog problem as that problem, pattern rule included', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern] = reportFixtures();
    $problem = Problem::factory()->create(['platform' => 'leetcode', 'external_id' => 'two-sum']);
    $pattern->problems()->attach($problem);
    $unlinkedPattern = Pattern::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://leetcode.com/problems/two-sum/description/',
        'pattern_id' => $unlinkedPattern->id,
        'result' => 'solved',
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_url' => 'Ese problema ya está en el catálogo y no pertenece a ese patrón.']);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://leetcode.com/problems/two-sum/description/',
        'problem_title' => 'Suma de dos',
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);

    $this->assertDatabaseHas('reports', ['problem_id' => $problem->id, 'external_problem_id' => null, 'problem_title' => null]);
    $this->assertDatabaseCount('external_problems', 0);
});

it('recognizes a catalog problem saved with only its link when a report pastes another spelling of it', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern] = reportFixtures();
    $problem = Problem::factory()->create(['url' => 'https://leetcode.com/problems/two-sum/']);
    $pattern->problems()->attach($problem);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://www.leetcode.com/problems/Two-Sum/description/',
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    $this->assertDatabaseHas('reports', ['user_id' => $user->id, 'problem_id' => $problem->id, 'external_problem_id' => null]);
    $this->assertDatabaseCount('external_problems', 0);
});

it('asks for exactly one way of naming the problem', function (array $payload, string $field, string $message): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/user/reports', [
        ...array_map(fn ($value) => $value === ':problem' ? $problem->id : $value, $payload),
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(422)->assertJsonValidationErrors([$field => $message]);

    $this->assertDatabaseCount('reports', 0);
    Http::assertNothingSent();
})->with([
    'nothing' => [[], 'problem_id', 'Indica el problema: elígelo del catálogo, pega su link o escribe su nombre.'],
    'blank title' => [['problem_title' => '   '], 'problem_id', 'Indica el problema: elígelo del catálogo, pega su link o escribe su nombre.'],
    'catalog and link' => [['problem_id' => ':problem', 'problem_url' => 'https://cses.fi/problemset/task/1640'], 'problem_id', 'Elige un problema del catálogo o indica uno de fuera, no ambos.'],
    'catalog and title' => [['problem_id' => ':problem', 'problem_title' => 'Two Sum'], 'problem_id', 'Elige un problema del catálogo o indica uno de fuera, no ambos.'],
    'unrecognized link' => [['problem_url' => 'https://www.hackerrank.com/challenges/two-sum/problem'], 'problem_url', 'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
    'look-alike host' => [['problem_url' => 'https://codeforces.com.evil.io/problemset/problem/1850/A'], 'problem_url', 'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
    'long title' => [['problem_title' => str_repeat('a', 151)], 'problem_title', 'El nombre del problema no puede superar los 150 caracteres.'],
]);

it('keeps a frozen pattern frozen for an outside problem and still files the attempt', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'next_review_due' => now()->addDays(3),
        'last_review' => now()->subDays(3),
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://cses.fi/problemset/task/1640',
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201)->assertJsonPath('meta.cooldown_active', true);

    $this->assertDatabaseHas('reports', ['user_id' => $user->id, 'external_problem_id' => ExternalProblem::sole()->id]);
    Http::assertNothingSent();
});

/*
|--------------------------------------------------------------------------
| FSRS service down
|--------------------------------------------------------------------------
*/

it('returns 503 and saves nothing when the FSRS service fails', function (): void {
    Http::fake(['*/review' => Http::response('', 500)]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(503)
        ->assertJsonPath('type', 'https://corex.app/problems/fsrs-unavailable')
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->assertDatabaseCount('reports', 0);
    $this->assertDatabaseCount('pattern_states', 0);
});

it('creates no outside problem either when the FSRS service fails', function (): void {
    Http::fake(['*/review' => Http::response('', 500)]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_url' => 'https://codeforces.com/problemset/problem/1850/A',
        'pattern_id' => Pattern::factory()->create()->id,
        'result' => 'solved',
    ])->assertStatus(503);

    $this->assertDatabaseCount('external_problems', 0);
    $this->assertDatabaseCount('reports', 0);
});

it('refuses to send the FSRS secret over plain http outside loopback or without a secret', function (array $config): void {
    config($config);
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(503)
        ->assertJsonPath('type', 'https://corex.app/problems/fsrs-unavailable');

    Http::assertNothingSent();
    $this->assertDatabaseCount('reports', 0);
})->with([
    'plain http to a remote host' => [['services.fsrs.url' => 'http://fsrs.internal:8001']],
    'missing shared secret' => [['services.fsrs.secret' => '']],
]);

it('sends the FSRS review over https to a remote host', function (): void {
    config(['services.fsrs.url' => 'https://fsrs.internal']);
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);
});

it('fails closed with 503 when the FSRS service answers outside its contract', function (array $body): void {
    Http::fake(['*/review' => Http::response($body)]);
    [$user, $pattern, $problem] = reportFixtures();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(503)
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->assertDatabaseCount('reports', 0);
    $this->assertDatabaseCount('pattern_states', 0);
})->with([
    'unknown state' => fn (): array => fsrsResponse(['state' => 'suspended']),
    'missing stability' => fn (): array => array_diff_key(fsrsResponse(), ['stability' => true]),
    'natural due that is not a date' => fn (): array => fsrsResponse(['natural_due' => 'soon']),
]);

it('renders the message date in Mexico time without changing the returned UTC date', function (): void {
    // Freeze "now" well before the due date so the message uses an absolute date, not "en X días".
    $this->travelTo(Carbon::parse('2026-09-01T10:00:00Z'));

    // 02:00 UTC falls on the previous day (Sept 9) 20:00 in America/Mexico_City.
    Http::fake(['*/review' => Http::response(fsrsResponse([
        'next_review_due' => '2026-09-10T02:00:00Z',
        'retrievability_before' => null,
    ]))]);
    [$user, $pattern, $problem] = reportFixtures();

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertStatus(201);

    // The human-readable message uses the Mexico-local date (Sept 9)...
    expect($response->json('message'))->toContain('9 de septiembre');

    // ...but the machine-readable date returned to the client stays the real UTC value (Sept 10, 02:00).
    expect($response->json('data.next_review_due'))->toContain('2026-09-10T02:00:00')
        ->and($response->json('meta.next_review_due'))->toContain('2026-09-10T02:00:00');
});

/*
|--------------------------------------------------------------------------
| Concurrency (one report per pattern at a time)
|--------------------------------------------------------------------------
*/

it('holds the pattern lock across the FSRS call and frees it afterwards', function (): void {
    [$user, $pattern, $problem] = reportFixtures();
    $key = "pattern-review:{$user->id}:{$pattern->id}";
    $lockedDuringFsrs = null;
    Http::fake(['*/review' => function () use ($key, &$lockedDuringFsrs) {
        $lockedDuringFsrs = ! Cache::lock($key, 10)->get();

        return Http::response(fsrsResponse());
    }]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    expect($lockedDuringFsrs)->toBeTrue()
        ->and(Cache::lock($key, 10)->get())->toBeTrue();
});

it('returns 409 and saves nothing while another report on the same pattern holds the lock', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    Sleep::fake(syncWithCarbon: true);
    [$user, $pattern, $problem] = reportFixtures();
    Cache::lock("pattern-review:{$user->id}:{$pattern->id}", 60)->get();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertConflict()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/request-in-progress',
            'title' => 'Solicitud en curso',
            'status' => 409,
            'detail' => 'Otra solicitud sobre este recurso sigue en proceso. Inténtalo de nuevo en unos segundos.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json');

    Http::assertNothingSent();
    $this->assertDatabaseCount('reports', 0);
    $this->assertDatabaseCount('pattern_states', 0);
});

it('shares one lock for a pattern however its id is spelled', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    Sleep::fake(syncWithCarbon: true);
    [$user, $pattern, $problem] = reportFixtures();
    Cache::lock("pattern-review:{$user->id}:{$pattern->id}", 60)->get();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => "+{$pattern->id}",
        'result' => 'solved',
    ])->assertConflict();

    Http::assertNothingSent();
    $this->assertDatabaseCount('reports', 0);
});

it('does not block a report on another pattern while one pattern is locked', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();
    $busyPattern = Pattern::factory()->create();
    Cache::lock("pattern-review:{$user->id}:{$busyPattern->id}", 60)->get();

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])->assertCreated();

    $this->assertDatabaseCount('pattern_states', 1);
});

/*
|--------------------------------------------------------------------------
| Cooldown (freeze once the pattern is scheduled >= 12h out)
|--------------------------------------------------------------------------
*/

it('freezes the schedule when the pattern is already scheduled far out', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse())]);
    [$user, $pattern, $problem] = reportFixtures();

    // Next review is 3 days away: the pattern is settled, so an early re-review is frozen.
    $state = PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
        'next_review_due' => now()->addDays(3),
        'last_review' => now()->subDays(3),
    ]);

    $response = $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('meta.cooldown_active', true)
        ->assertJsonPath('meta.schedule_advanced', false);
    expect($response->json('message'))->toContain('no adelantamos su calendario');

    // The report was saved for history...
    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ]);
    // ...but the state was NOT recalculated (stability unchanged).
    expect($state->fresh()->stability)->toBe(4.9);

    // FSRS was never called.
    Http::assertNothingSent();
});

it('lets FSRS run on a short learning step even when the last review was moments ago', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();

    // A learning-phase card due in 10 minutes: the student is meant to drill it, so no freeze,
    // even though the last review was just now (the old last_review-based cooldown would block this).
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'learning',
        'step' => 0,
        'stability' => 4.9,
        'next_review_due' => now()->addMinutes(10),
        'last_review' => now(),
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.cooldown_active', false)
        ->assertJsonPath('meta.schedule_advanced', true);

    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'stability' => 30.0,
    ]);
    Http::assertSentCount(1);
});

it('lets FSRS run when the pattern is overdue', function (): void {
    Http::fake(['*/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();

    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 4.9,
        'next_review_due' => now()->subDay(),
        'last_review' => now()->subDays(8),
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertStatus(201)
        ->assertJsonPath('meta.cooldown_active', false)
        ->assertJsonPath('meta.schedule_advanced', true);

    Http::assertSentCount(1);
});

it('applies the twelve-hour cooldown boundary when recording a report', function (int $secondsUntilDue, bool $cooldown, float $stability, int $requests): void {
    $this->travelTo(Carbon::parse('2026-09-06T10:00:00Z'));
    Http::preventStrayRequests();
    Http::fake(['http://127.0.0.1:8001/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();
    $state = PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'stability' => 4.9,
        'last_review' => now()->subDays(5),
        'next_review_due' => now()->addSeconds($secondsUntilDue),
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ])
        ->assertCreated()
        ->assertJsonPath('meta.cooldown_active', $cooldown);

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $problem->id,
        'result' => 'solved',
    ]);
    expect($state->fresh()->stability)->toBe($stability);
    Http::assertSentCount($requests);
})->with([
    'one second before the boundary' => [43199, false, 30.0, 1],
    'exactly at the boundary' => [43200, true, 4.9, 0],
]);

it('lets a failed pattern be retried at once, then freezes the day the retry schedules', function (): void {
    $this->travelTo(Carbon::parse('2026-10-13T18:18:00Z'));
    Http::preventStrayRequests();
    Http::fake(['http://127.0.0.1:8001/review' => Http::sequence()
        ->push(fsrsResponse(['stability' => 0.21, 'last_review' => '2026-10-13T18:18:00Z', 'next_review_due' => '2026-10-13T22:18:00Z']))
        ->push(fsrsResponse(['stability' => 0.25, 'last_review' => '2026-10-13T18:18:00Z', 'next_review_due' => '2026-10-14T18:18:00Z'])),
    ]);
    [$user, $pattern, $problem] = reportFixtures();
    $report = fn (string $result) => $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => $result,
    ])->assertCreated();

    // Back four hours later, shown in the display timezone (12:18 -> 16:18 in Mexico City).
    $failed = $report('failed')->assertJsonPath('meta.cooldown_active', false);
    expect($failed->json('message'))->toContain('hoy a las 16:18');

    $report('solved')->assertJsonPath('meta.cooldown_active', false);

    $report('solved')
        ->assertJsonPath('meta.cooldown_active', true)
        ->assertJsonPath('meta.cooldown_remaining_hours', 12);

    expect($user->reports()->count())->toBe(3)
        ->and($user->patternStates()->sole()->stability)->toBe(0.25);
    Http::assertSentCount(2);
});

it('freezes a pattern just hinted until twelve hours before its review', function (): void {
    $this->travelTo(Carbon::parse('2026-10-13T18:18:00Z'));
    Http::preventStrayRequests();
    Http::fake(['http://127.0.0.1:8001/review' => Http::sequence()
        ->push(fsrsResponse(['stability' => 1.29, 'last_review' => '2026-10-13T18:18:00Z', 'next_review_due' => '2026-10-14T18:18:00Z']))
        ->push(fsrsResponse(['stability' => 4.1, 'last_review' => '2026-10-14T06:18:01Z', 'next_review_due' => '2026-10-18T06:18:01Z'])),
    ]);
    [$user, $pattern, $problem] = reportFixtures();
    $report = fn (string $result) => $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => $result,
    ])->assertCreated();

    $hinted = $report('hinted')->assertJsonPath('meta.cooldown_active', false);
    expect($hinted->json('message'))->toContain('mañana a las 12:18');

    $this->travelTo(Carbon::parse('2026-10-14T06:00:00Z'));
    $frozen = $report('solved')
        ->assertJsonPath('meta.cooldown_active', true)
        ->assertJsonPath('meta.cooldown_remaining_hours', 1);
    expect($frozen->json('message'))->toContain('tu próximo repaso es el 14 de octubre de 2026');

    $this->travelTo(Carbon::parse('2026-10-14T06:18:01Z'));
    $report('solved')->assertJsonPath('meta.cooldown_active', false);

    expect($user->patternStates()->sole()->stability)->toBe(4.1);
    Http::assertSentCount(2);
});

it('preserves existing memory and history with 503 when FSRS is unavailable', function (): void {
    $this->travelTo(Carbon::parse('2026-09-06T10:00:00Z'));
    Http::preventStrayRequests();
    Http::fake(['http://127.0.0.1:8001/review' => Http::response([], 503)]);
    [$user, $pattern, $problem] = reportFixtures();
    $state = PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => now()->subHour(),
    ]);
    $before = $state->fresh()->getAttributes();
    $report = Report::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $problem->id,
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'failed',
    ])
        ->assertServiceUnavailable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://corex.app/problems/fsrs-unavailable');

    $this->assertDatabaseCount('reports', 1);
    $this->assertModelExists($report);
    expect($state->fresh()->getAttributes())->toEqual($before);
    Http::assertSentCount(1);
});

it('updates only the chosen pattern and user when a problem belongs to multiple patterns', function (): void {
    $this->travelTo(Carbon::parse('2026-09-06T10:00:00Z'));
    Http::preventStrayRequests();
    Http::fake(['http://127.0.0.1:8001/review' => Http::response(fsrsResponse(['stability' => 30.0]))]);
    [$user, $pattern, $problem] = reportFixtures();
    $otherPattern = Pattern::factory()->create();
    $otherPattern->problems()->attach($problem);
    $otherPatternState = PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => $otherPattern->id,
        'stability' => 7.0,
    ]);
    $otherUserState = PatternState::factory()->reviewed()->create([
        'pattern_id' => $pattern->id,
        'stability' => 21.0,
    ]);

    $this->actingAs($user)->postJson('/api/user/reports', [
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
        'review_duration' => 45000,
    ])
        ->assertCreated()
        ->assertJsonPath('data.pattern_id', $pattern->id)
        ->assertJsonPath('data.stability', 30);

    $this->assertDatabaseHas('reports', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $problem->id,
        'review_duration' => 45000,
    ]);
    $this->assertDatabaseHas('pattern_states', [
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'stability' => 30.0,
    ]);
    expect($otherPatternState->fresh()->stability)->toBe(7.0);
    expect($otherUserState->fresh()->stability)->toBe(21.0);
    Http::assertSent(fn ($request) => $request['state'] === null
        && $request['review_duration_ms'] === 45000
        && $request['result'] === 'solved');
});

/*
|--------------------------------------------------------------------------
| Detail
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to a report', function (): void {
    $this->getJson('/api/user/reports/1')->assertStatus(401);
});

it('shows a single report with its problem, pattern and current state', function (): void {
    [$user, $pattern, $problem] = reportFixtures();

    $report = Report::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $problem->id,
        'result' => 'solved',
    ]);
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    $this->actingAs($user)->getJson("/api/user/reports/{$report->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Report obtenido correctamente.')
        ->assertJsonPath('data.id', $report->id)
        ->assertJsonPath('data.problem.id', $problem->id)
        ->assertJsonPath('data.pattern.id', $pattern->id)
        ->assertJsonPath('data.pattern_state.state', 'review');
});

it('shows where the problem of a report came from, rebuilding outside links', function (): void {
    [$user, $pattern, $problem] = reportFixtures();
    $problem->update(['platform' => 'leetcode', 'external_id' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/']);
    $external = ExternalProblem::factory()->create(['platform' => 'atcoder', 'external_id' => 'dp/dp_a']);

    $catalog = Report::factory()->create(['user_id' => $user->id, 'pattern_id' => $pattern->id, 'problem_id' => $problem->id]);
    $titled = Report::factory()->external($external, 'Frog 1')->create(['user_id' => $user->id, 'pattern_id' => $pattern->id]);
    $untitled = Report::factory()->external($external)->create(['user_id' => $user->id, 'pattern_id' => $pattern->id]);
    $custom = Report::factory()->custom('Ejercicio 3 del libro')->create(['user_id' => $user->id, 'pattern_id' => $pattern->id]);

    $problemOf = fn (Report $report): array => $this->actingAs($user)->getJson("/api/user/reports/{$report->id}")->assertOk()->json('data.problem');

    expect($problemOf($catalog))->toBe([
        'id' => $problem->id, 'problem_name' => $problem->title, 'slug' => $problem->slug,
        'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => $problem->difficulty,
        'platform' => 'leetcode', 'source' => 'catalog',
    ])->and($problemOf($titled))->toBe([
        'id' => null, 'problem_name' => 'Frog 1', 'slug' => null,
        'url' => 'https://atcoder.jp/contests/dp/tasks/dp_a', 'difficulty' => null,
        'platform' => 'atcoder', 'source' => 'external',
    ])->and($problemOf($untitled)['problem_name'])->toBe('AtCoder dp_a')
        ->and($problemOf($custom))->toBe([
            'id' => null, 'problem_name' => 'Ejercicio 3 del libro', 'slug' => null,
            'url' => null, 'difficulty' => null, 'platform' => null, 'source' => 'custom',
        ]);
});

it('returns 404 problem+json for a non-existent report', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/reports/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found')
        ->assertJsonPath('detail', 'El report solicitado no existe.');
});

it('returns 404 without querying for a non-numeric report id', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/reports/abc')
        ->assertNotFound()
        ->assertJsonPath('detail', 'El recurso solicitado no existe.');
});

it('does not expose another user report', function (): void {
    [$user, $pattern, $problem] = reportFixtures();
    $other = User::factory()->create();

    $report = Report::factory()->create([
        'user_id' => $other->id,
        'pattern_id' => $pattern->id,
        'problem_id' => $problem->id,
    ]);

    $this->actingAs($user)->getJson("/api/user/reports/{$report->id}")
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});
