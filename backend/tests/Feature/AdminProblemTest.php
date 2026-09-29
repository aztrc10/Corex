<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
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
