<?php

use App\Models\Pattern;
use App\Models\PatternState;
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

it('rejects unauthenticated access to patterns', function (): void {
    $this->getJson('/api/admin/patterns')->assertStatus(401);
});

it('forbids regular users from managing patterns', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/admin/patterns')->assertStatus(403);
    $this->actingAs($user)->postJson('/api/admin/patterns', [])->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Index + filters
|--------------------------------------------------------------------------
*/

it('lists and paginates patterns', function (): void {
    Pattern::factory()->count(3)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/patterns')
        ->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => [['id', 'pattern_name', 'slug', 'tier', 'problems_per_pattern']],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])
        ->assertJsonCount(3, 'data');
});

it('filters patterns by name and tier', function (): void {
    Pattern::factory()->tier(1)->create(['name' => 'Sliding Window', 'slug' => 'sliding-window']);
    Pattern::factory()->tier(2)->create(['name' => 'Greedy', 'slug' => 'greedy']);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?pattern_name=slid')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pattern_name', 'Sliding Window');

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?tier=2')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pattern_name', 'Greedy');
});

it('filters patterns case-insensitively', function (): void {
    Pattern::factory()->create(['name' => 'Binary Search', 'slug' => 'binary-search']);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?pattern_name=BINARY')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pattern_name', 'Binary Search');
});

it('resolves a pattern by slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'binary-search']);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns/binary-search')
        ->assertOk()->assertJsonPath('data.id', $pattern->id);
});

it('looks up a numeric-looking key that is not a canonical id as a slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => '1e2']);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns/1e2')
        ->assertOk()->assertJsonPath('data.id', $pattern->id);
});

it('answers 404 for a signed or zero-padded id instead of aliasing the canonical one', function (string $prefix): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->getJson('/api/admin/patterns/'.rawurlencode($prefix.$pattern->id))
        ->assertNotFound()
        ->assertJsonPath('detail', 'El patrón solicitado no existe.');
})->with(['sign' => '+', 'leading zero' => '0']);

/*
|--------------------------------------------------------------------------
| Store
|--------------------------------------------------------------------------
*/

it('creates a pattern and derives the slug', function (): void {
    $response = $this->actingAs($this->admin)->postJson('/api/admin/patterns', [
        'pattern_name' => 'Union Find',
        'tier' => 3,
        'description' => 'Grupos conectados.',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.pattern_name', 'Union Find')
        ->assertJsonPath('data.slug', 'union-find')
        ->assertJsonPath('data.tier', 3)
        ->assertJsonPath('data.track', 'both');

    $this->assertDatabaseHas('patterns', ['slug' => 'union-find', 'tier' => 3, 'track' => 'both']);
});

it('validates pattern creation', function (): void {
    $admin = $this->admin;

    $this->actingAs($admin)->postJson('/api/admin/patterns', [])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name', 'tier']);

    Pattern::factory()->create(['name' => 'Greedy', 'slug' => 'greedy']);
    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'Greedy', 'tier' => 2])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name']);

    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'X', 'tier' => 6])
        ->assertStatus(422)->assertJsonValidationErrors(['tier' => 'El tier debe ser un número del 1 al 5.']);
});

it('creates a competitive pattern in tier 5', function (): void {
    $this->actingAs($this->admin)->postJson('/api/admin/patterns', ['pattern_name' => 'XOR Basis', 'tier' => 5, 'track' => 'competitive'])
        ->assertCreated()
        ->assertJsonPath('data.tier', 5)
        ->assertJsonPath('data.track', 'competitive');

    $this->assertDatabaseHas('patterns', ['slug' => 'xor-basis', 'tier' => 5, 'track' => 'competitive']);
});

it('rejects a track other than interview, competitive or both with 422', function (): void {
    $this->actingAs($this->admin)->postJson('/api/admin/patterns', ['pattern_name' => 'XOR Basis', 'tier' => 5, 'track' => 'olympiad'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['track' => 'El track debe ser interview, competitive o both.']);

    $this->assertDatabaseMissing('patterns', ['slug' => 'xor-basis']);
});

it('rejects a different name that collides on the derived slug', function (): void {
    Pattern::factory()->create(['name' => 'Union Find', 'slug' => 'union-find']);

    // Different name (passes the name-unique rule) but same slug → must be a clean 422, not a 500.
    $this->actingAs($this->admin)->postJson('/api/admin/patterns', ['pattern_name' => 'union find', 'tier' => 3])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name']);
});

it('returns 409 when a concurrent write takes the slug after validation passed', function (): void {
    Pattern::creating(function (): void {
        DB::table('patterns')->insert(['name' => 'Rival Union Find', 'slug' => 'union-find', 'tier' => 1]);
    });

    $this->actingAs($this->admin)->postJson('/api/admin/patterns', ['pattern_name' => 'Union Find', 'tier' => 3])
        ->assertConflict()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/conflict',
            'title' => 'Conflicto',
            'status' => 409,
            'detail' => 'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->assertDatabaseCount('patterns', 1);
    $this->assertDatabaseHas('patterns', ['name' => 'Rival Union Find', 'slug' => 'union-find']);
});

/*
|--------------------------------------------------------------------------
| Show / Update / Destroy
|--------------------------------------------------------------------------
*/

it('shows a pattern and 404s when missing', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->getJson("/api/admin/patterns/{$pattern->id}")
        ->assertOk()->assertJsonPath('data.id', $pattern->id);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

it('updates a pattern partially and keeps name unique', function (): void {
    $admin = $this->admin;
    $pattern = Pattern::factory()->create(['name' => 'Old', 'slug' => 'old', 'tier' => 1]);
    Pattern::factory()->create(['name' => 'Taken', 'slug' => 'taken']);

    $this->actingAs($admin)->patchJson("/api/admin/patterns/{$pattern->id}", ['pattern_name' => 'New Name'])
        ->assertOk()
        ->assertJsonPath('data.pattern_name', 'New Name')
        ->assertJsonPath('data.slug', 'new-name');

    // same name on itself is fine
    $this->actingAs($admin)->patchJson("/api/admin/patterns/{$pattern->id}", ['pattern_name' => 'New Name'])
        ->assertOk();

    // colliding with another pattern fails
    $this->actingAs($admin)->patchJson("/api/admin/patterns/{$pattern->id}", ['pattern_name' => 'Taken'])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name']);

    $this->actingAs($admin)->patchJson('/api/admin/patterns/999999', ['pattern_name' => 'Z'])
        ->assertStatus(404);
});

it('moves a pattern to another track', function (): void {
    $pattern = Pattern::factory()->competitiveOnly()->create();

    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$pattern->id}", ['track' => 'interview'])
        ->assertOk()
        ->assertJsonPath('data.track', 'interview');

    expect($pattern->fresh()->track)->toBe('interview');
});

it('treats a null sort order on update as no explicit order', function (): void {
    $pattern = Pattern::factory()->create(['sort_order' => 4]);

    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$pattern->id}", ['sort_order' => null])
        ->assertOk()
        ->assertJsonPath('data.sort_order', 0);

    expect($pattern->fresh()->sort_order)->toBe(0);
});

it('answers 404 before validation when the route key carries quotes and commas', function (): void {
    $pattern = Pattern::factory()->create(['name' => 'Sliding Window', 'slug' => 'sliding-window']);

    // A crafted key resolves no pattern, so it never reaches Rule::unique()->ignore() to inject parameters.
    $key = rawurlencode('x",slug,"sliding-window');

    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$key}", ['pattern_name' => 'Sliding Window'])
        ->assertNotFound()
        ->assertJsonPath('detail', 'El patrón solicitado no existe.');

    expect($pattern->fresh()->name)->toBe('Sliding Window');
});

it('answers 404 rather than 422 when the pattern is missing and the body is invalid', function (): void {
    $this->actingAs($this->admin)->patchJson('/api/admin/patterns/does-not-exist', ['tier' => 9])
        ->assertNotFound()
        ->assertJsonPath('detail', 'El patrón solicitado no existe.');
});

it('deletes a pattern and cascades its relations', function (): void {
    $admin = $this->admin;
    $pattern = Pattern::factory()->hasProblems(2)->create();
    $problemIds = $pattern->problems->pluck('id');

    $this->actingAs($admin)->deleteJson("/api/admin/patterns/{$pattern->id}")
        ->assertOk()->assertJsonPath('message', 'Patrón eliminado correctamente.');

    $this->assertDatabaseMissing('patterns', ['id' => $pattern->id]);
    foreach ($problemIds as $id) {
        $this->assertDatabaseMissing('pattern_problem', ['pattern_id' => $pattern->id, 'problem_id' => $id]);
    }

    $this->actingAs($admin)->deleteJson('/api/admin/patterns/999999')->assertStatus(404);
});

it('refuses with 409 to delete a pattern that users have reported on, keeping their history', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    $report = Report::factory()->create(['pattern_id' => $pattern->id, 'problem_id' => $problem->id]);
    $state = PatternState::factory()->create(['user_id' => $report->user_id, 'pattern_id' => $pattern->id]);

    $this->actingAs($this->admin)->deleteJson("/api/admin/patterns/{$pattern->id}")
        ->assertConflict()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/resource-in-use',
            'title' => 'Recurso en uso',
            'status' => 409,
            'detail' => 'No se puede eliminar el patrón porque tiene reportes de usuarios; se conservan como su historial.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->assertModelExists($pattern);
    $this->assertModelExists($report);
    $this->assertModelExists($state);
    $this->assertDatabaseHas('pattern_problem', ['pattern_id' => $pattern->id, 'problem_id' => $problem->id]);
});

it('answers 409 when a report lands between the check and the delete', function (): void {
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    Pattern::deleting(function (Pattern $deleting) use ($problem): void {
        Report::factory()->create(['pattern_id' => $deleting->id, 'problem_id' => $problem->id]);
    });

    $this->actingAs($this->admin)->deleteJson("/api/admin/patterns/{$pattern->id}")
        ->assertConflict()
        ->assertJsonPath('type', 'https://corex.app/problems/resource-in-use');

    $this->assertModelExists($pattern);
});

it('returns as many patterns per page as asked, within bounds', function (): void {
    Pattern::factory()->count(25)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?per_page=100')
        ->assertOk()
        ->assertJsonCount(25, 'data')
        ->assertJsonPath('meta.per_page', 100);

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?per_page=101')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['per_page']);
});
