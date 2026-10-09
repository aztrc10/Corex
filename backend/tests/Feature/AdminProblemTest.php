<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to the problem catalog', function (): void {
    $this->getJson('/api/admin/problems')->assertStatus(401);
});

it('forbids regular users from managing problems', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/admin/problems')->assertStatus(403);
    $this->actingAs($user)->postJson('/api/admin/problems', [])->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Catalog index
|--------------------------------------------------------------------------
*/

it('lists the whole catalog and filters by name', function (): void {
    $pattern = Pattern::factory()->create();
    $binary = Problem::factory()->create(['title' => 'Binary Search', 'slug' => 'binary-search']);
    $twoSum = Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);
    $pattern->problems()->attach([$binary->id, $twoSum->id]);
    // Unlike the old nested route, a problem of another pattern belongs in the catalog.
    Pattern::factory()->hasProblems(1)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/problems')
        ->assertOk()->assertJsonCount(3, 'data');

    // Case-insensitive match: "BINARY" must find "Binary Search".
    $this->actingAs($this->admin)->getJson('/api/admin/problems?problem_name=BINARY')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'Binary Search');
});

it('exposes the patterns each problem is linked to', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'hashmap-hashset']);
    $pattern->problems()->attach(Problem::factory()->create());

    $this->actingAs($this->admin)->getJson('/api/admin/problems')
        ->assertOk()
        ->assertJsonPath('data.0.patterns.0.slug', 'hashmap-hashset');
});

it('filters the catalog by pattern id and by slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'hashmap-hashset']);
    $pattern->problems()->attach(Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']));
    Pattern::factory()->hasProblems(2)->create();

    $this->actingAs($this->admin)->getJson("/api/admin/problems?pattern={$pattern->id}")
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'Two Sum');

    $this->actingAs($this->admin)->getJson('/api/admin/problems?pattern=hashmap-hashset')
        ->assertOk()->assertJsonCount(1, 'data');
});

it('filters the catalog by a numeric-looking slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => '1e2']);
    $pattern->problems()->attach(Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']));
    Pattern::factory()->hasProblems(2)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/problems?pattern=1e2')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'Two Sum');
});

it('filters the catalog by difficulty', function (): void {
    Problem::factory()->create(['title' => 'Easy One', 'slug' => 'easy-one', 'difficulty' => 'easy']);
    Problem::factory()->create(['title' => 'Hard One', 'slug' => 'hard-one', 'difficulty' => 'hard']);

    $this->actingAs($this->admin)->getJson('/api/admin/problems?difficulty=hard')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'Hard One');
});

it('returns an empty page when the pattern filter matches nothing', function (): void {
    Pattern::factory()->hasProblems(2)->create();

    // A missing pattern is now a filter with no matches, not a missing resource.
    $this->actingAs($this->admin)->getJson('/api/admin/problems?pattern=does-not-exist')
        ->assertOk()->assertJsonCount(0, 'data');
});

it('paginates the catalog in pages of twenty', function (): void {
    Problem::factory()->count(25)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/problems')
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.last_page', 2);
});

/*
|--------------------------------------------------------------------------
| Flat store (create + link through pattern_ids)
|--------------------------------------------------------------------------
*/

it('creates a problem and links it to the given pattern', function (): void {
    $pattern = Pattern::factory()->create();

    $response = $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Valid Parentheses',
        'url' => 'https://leetcode.com/problems/valid-parentheses/',
        'difficulty' => 'easy',
        'pattern_ids' => [$pattern->id],
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.problem_name', 'Valid Parentheses')
        ->assertJsonPath('data.slug', 'valid-parentheses');

    $this->assertDatabaseHas('pattern_problem', [
        'pattern_id' => $pattern->id,
        'problem_id' => $response->json('data.id'),
    ]);
});

it('links a new problem to several patterns at once', function (): void {
    $hashmap = Pattern::factory()->create();
    $twoPointers = Pattern::factory()->create();

    $response = $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Longest Consecutive Sequence',
        'pattern_ids' => [$hashmap->id, $twoPointers->id],
    ]);

    $response->assertStatus(201)->assertJsonCount(2, 'data.patterns');

    $problemId = $response->json('data.id');
    $this->assertDatabaseHas('pattern_problem', ['pattern_id' => $hashmap->id, 'problem_id' => $problemId]);
    $this->assertDatabaseHas('pattern_problem', ['pattern_id' => $twoPointers->id, 'problem_id' => $problemId]);
});

it('requires at least one pattern on store', function (): void {
    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Orphan Problem',
    ])->assertStatus(422)->assertJsonValidationErrors(['pattern_ids']);

    $this->assertDatabaseMissing('problems', ['slug' => 'orphan-problem']);
});

it('rejects a pattern that does not exist on store', function (): void {
    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Whatever',
        'pattern_ids' => [999999],
    ])->assertStatus(422)->assertJsonValidationErrors(['pattern_ids.0']);

    $this->assertDatabaseMissing('problems', ['slug' => 'whatever']);
});

it('rejects a duplicate problem title on store', function (): void {
    $pattern = Pattern::factory()->create();
    Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);

    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Two Sum',
        'pattern_ids' => [$pattern->id],
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_name']);
});

it('returns 409 and links nothing when a concurrent write takes the slug after validation passed', function (): void {
    $pattern = Pattern::factory()->create();
    Problem::creating(function (): void {
        DB::table('problems')->insert(['title' => 'Rival Two Sum', 'slug' => 'two-sum']);
    });

    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Two Sum',
        'pattern_ids' => [$pattern->id],
    ])
        ->assertConflict()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/conflict',
            'title' => 'Conflicto',
            'status' => 409,
            'detail' => 'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json');

    // The rival shares this connection, so the store's rollback also removes it; what matters is that
    // no half-created problem or pattern link survives.
    $this->assertDatabaseCount('problems', 0);
    $this->assertDatabaseCount('pattern_problem', 0);
});

it('validates difficulty on store', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Some Problem',
        'difficulty' => 'impossible',
        'pattern_ids' => [$pattern->id],
    ])->assertStatus(422)->assertJsonValidationErrors(['difficulty']);
});

it('stores the rating of the judge with the problem', function (): void {
    $pattern = Pattern::factory()->create();

    $response = $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Holes',
        'url' => 'https://codeforces.com/problemset/problem/13/E',
        'difficulty' => 'hard',
        'rating' => 2700,
        'pattern_ids' => [$pattern->id],
    ]);

    $response->assertCreated()->assertJsonPath('data.rating', 2700);
    $this->assertDatabaseHas('problems', ['id' => $response->json('data.id'), 'rating' => 2700]);
});

it('rejects a rating outside 0 to 4000 with 422', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Holes',
        'rating' => 5000,
        'pattern_ids' => [$pattern->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['rating' => 'El rating debe ser un número entre 0 y 4000.']);

    $this->assertDatabaseMissing('problems', ['title' => 'Holes']);
});

it('clears the rating of a problem on update', function (): void {
    $problem = Problem::factory()->create(['rating' => 1800]);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$problem->id}", ['rating' => null])
        ->assertOk()
        ->assertJsonPath('data.rating', null);

    expect($problem->fresh()->rating)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Judge identity
|--------------------------------------------------------------------------
*/

it('derives the judge identity from the link and stores the rebuilt link', function (?string $url, ?string $platform, ?string $externalId, ?string $storedUrl): void {
    $pattern = Pattern::factory()->create();

    $response = $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Some Problem',
        'url' => $url,
        'pattern_ids' => [$pattern->id],
    ])->assertCreated()->assertJsonPath('data.platform', $platform)->assertJsonPath('data.url', $storedUrl);

    $problem = Problem::findOrFail($response->json('data.id'));
    expect($problem->platform?->value)->toBe($platform)
        ->and($problem->external_id)->toBe($externalId);
})->with([
    'recognized judge' => ['https://codeforces.com/contest/1850/problem/a?locale=es', 'codeforces', '1850A', 'https://codeforces.com/problemset/problem/1850/A'],
    'another site' => ['https://www.hackerrank.com/challenges/two-sum/problem', 'other', null, 'https://www.hackerrank.com/challenges/two-sum/problem'],
    'no link' => [null, null, null, null],
]);

it('keeps a judge problem from entering the catalog twice', function (): void {
    $pattern = Pattern::factory()->create();
    $existing = Problem::factory()->create(['platform' => 'leetcode', 'external_id' => 'two-sum']);
    $other = Problem::factory()->create();

    $this->actingAs($this->admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Two Sum Again',
        'url' => 'https://leetcode.com/problems/two-sum/description/',
        'pattern_ids' => [$pattern->id],
    ])->assertStatus(422)->assertJsonValidationErrors(['url' => 'Ese problema ya está en el catálogo.']);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$other->id}", [
        'url' => 'https://leetcode.com/problems/two-sum/',
    ])->assertStatus(422)->assertJsonValidationErrors(['url' => 'Ese problema ya está en el catálogo.']);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$existing->id}", [
        'url' => 'https://leetcode.com/problems/two-sum/',
    ])->assertOk();

    // Links from unrecognized sites carry no id, so they never collide.
    foreach (['First', 'Second'] as $title) {
        $this->actingAs($this->admin)->postJson('/api/admin/problems', [
            'problem_name' => "Kattis {$title}",
            'url' => 'https://open.kattis.com/problems/hello',
            'pattern_ids' => [$pattern->id],
        ])->assertCreated()->assertJsonPath('data.platform', 'other');
    }
});

it('takes over the reports users filed from outside the catalog when the admin adds the problem', function (string $method): void {
    $pattern = Pattern::factory()->create();
    $externalProblem = ExternalProblem::factory()->create(['platform' => 'cses', 'external_id' => '1640']);
    Report::factory()->external($externalProblem)->count(2)->create(['pattern_id' => $pattern->id]);
    $payload = ['problem_name' => 'Sum of Two Values', 'url' => 'https://cses.fi/problemset/task/1640', 'pattern_ids' => [$pattern->id]];

    $problemId = $method === 'store'
        ? $this->actingAs($this->admin)->postJson('/api/admin/problems', $payload)->assertCreated()->json('data.id')
        : $this->actingAs($this->admin)->patchJson('/api/admin/problems/'.Problem::factory()->create()->id, ['url' => $payload['url']])->assertOk()->json('data.id');

    expect($externalProblem->fresh()->status)->toBe(ExternalProblem::APPROVED)
        ->and($externalProblem->fresh()->problem_id)->toBe($problemId)
        ->and(Report::where('problem_id', $problemId)->count())->toBe(2);

    // The adopted reports are user history now, so the problem can no longer be deleted.
    $this->actingAs($this->admin)->deleteJson("/api/admin/problems/{$problemId}")
        ->assertStatus(409)->assertJsonPath('type', 'https://corex.app/problems/resource-in-use');
})->with(['store', 'update']);

/*
|--------------------------------------------------------------------------
| Flat show / update / destroy
|--------------------------------------------------------------------------
*/

it('shows a problem and 404s when missing', function (): void {
    $problem = Problem::factory()->create();

    $this->actingAs($this->admin)->getJson("/api/admin/problems/{$problem->id}")
        ->assertOk()->assertJsonPath('data.id', $problem->id);

    $this->actingAs($this->admin)->getJson('/api/admin/problems/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

it('updates a problem and re-derives the slug', function (): void {
    $problem = Problem::factory()->create(['title' => 'Old Title', 'slug' => 'old-title']);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$problem->id}", [
        'problem_name' => 'Brand New Title',
        'difficulty' => 'hard',
    ])
        ->assertOk()
        ->assertJsonPath('data.slug', 'brand-new-title')
        ->assertJsonPath('data.difficulty', 'hard');

    $this->actingAs($this->admin)->patchJson('/api/admin/problems/999999', ['problem_name' => 'Z'])
        ->assertStatus(404);
});

it('rejects with 422 an update to a title whose slug another problem already has', function (): void {
    $problem = Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);
    Problem::factory()->create(['title' => '3Sum', 'slug' => '3sum']);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$problem->id}", [
        'problem_name' => '3Sum',
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_name' => 'Ya existe un problema con ese título.']);

    $this->assertDatabaseHas('problems', ['id' => $problem->id, 'title' => 'Two Sum', 'slug' => 'two-sum']);
});

it('accepts an update that keeps the problem its own title', function (): void {
    $problem = Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum', 'difficulty' => 'easy']);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$problem->id}", [
        'problem_name' => 'Two Sum',
        'difficulty' => 'medium',
    ])->assertOk()->assertJsonPath('data.slug', 'two-sum');

    $this->assertDatabaseHas('problems', ['id' => $problem->id, 'slug' => 'two-sum', 'difficulty' => 'medium']);
});

it('deletes a problem and removes its pattern links', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    $this->actingAs($this->admin)->deleteJson("/api/admin/problems/{$problem->id}")
        ->assertOk()->assertJsonPath('message', 'Problema eliminado correctamente.');

    $this->assertDatabaseMissing('problems', ['id' => $problem->id]);
    $this->assertDatabaseMissing('pattern_problem', ['problem_id' => $problem->id]);

    $this->actingAs($this->admin)->deleteJson('/api/admin/problems/999999')->assertStatus(404);
});

it('hands the judge identity of a deleted problem back to the candidate inbox', function (): void {
    $problem = Problem::factory()->create(['url' => 'https://codeforces.com/problemset/problem/1850/A']);
    $externalProblem = ExternalProblem::factory()->status(ExternalProblem::APPROVED)
        ->create(['platform' => 'codeforces', 'external_id' => '1850A', 'problem_id' => $problem->id]);

    $this->actingAs($this->admin)->deleteJson("/api/admin/problems/{$problem->id}")->assertOk();

    $this->assertDatabaseHas('external_problems', [
        'id' => $externalProblem->id,
        'status' => ExternalProblem::PENDING,
        'problem_id' => null,
        'reviewed_at' => null,
    ]);
});

it('hands the judge problem a re-linked problem no longer is back to the inbox, with the reports it had adopted', function (?string $newUrl): void {
    Config::set('app.candidate_min_reporters', 1);
    $pattern = Pattern::factory()->create();
    $externalProblem = ExternalProblem::factory()->create(['platform' => 'codeforces', 'external_id' => '1850A']);
    $adopted = Report::factory()->external($externalProblem)->create(['pattern_id' => $pattern->id]);
    $problem = Problem::factory()->create(['url' => 'https://codeforces.com/problemset/problem/1850/A']);
    $direct = Report::factory()->create(['pattern_id' => $pattern->id, 'problem_id' => $problem->id]);

    $this->actingAs($this->admin)->patchJson("/api/admin/problems/{$problem->id}", ['url' => $newUrl])->assertOk();

    $this->assertDatabaseHas('external_problems', [
        'id' => $externalProblem->id,
        'status' => ExternalProblem::PENDING,
        'problem_id' => null,
        'reviewed_at' => null,
    ]);
    expect($adopted->fresh()->problem_id)->toBeNull()
        ->and($direct->fresh()->problem_id)->toBe($problem->id);
    $this->actingAs($this->admin)->getJson('/api/admin/problem-candidates')
        ->assertOk()
        ->assertJsonPath('data.0.id', $externalProblem->id)
        ->assertJsonPath('data.0.reporters', 1);
})->with([
    'another judge link' => 'https://codeforces.com/problemset/problem/1851/B',
    'a link to another site' => 'https://example.com/problems/42',
    'no link' => null,
]);

it('keeps the candidate approved when deleting its problem is refused', function (): void {
    $problem = Problem::factory()->create(['url' => 'https://codeforces.com/problemset/problem/1850/A']);
    $externalProblem = ExternalProblem::factory()->status(ExternalProblem::APPROVED)
        ->create(['platform' => 'codeforces', 'external_id' => '1850A', 'problem_id' => $problem->id]);
    Report::factory()->external($externalProblem)->create(['problem_id' => $problem->id]);

    $this->actingAs($this->admin)->deleteJson("/api/admin/problems/{$problem->id}")->assertStatus(409);

    $this->assertDatabaseHas('external_problems', [
        'id' => $externalProblem->id,
        'status' => ExternalProblem::APPROVED,
        'problem_id' => $problem->id,
    ]);
});

it('refuses with 409 to delete a problem that users have reported on, keeping their history', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    $report = Report::factory()->create(['pattern_id' => $pattern->id, 'problem_id' => $problem->id]);

    $this->actingAs($this->admin)->deleteJson("/api/admin/problems/{$problem->id}")
        ->assertConflict()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/resource-in-use',
            'title' => 'Recurso en uso',
            'status' => 409,
            'detail' => 'No se puede eliminar el problema porque tiene reportes de usuarios; se conservan como su historial.',
        ]);

    $this->assertModelExists($problem);
    $this->assertModelExists($report);
    $this->assertDatabaseHas('pattern_problem', ['pattern_id' => $pattern->id, 'problem_id' => $problem->id]);
});
