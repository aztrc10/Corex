<?php

use App\Models\Pattern;
use App\Models\User;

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

/*
|--------------------------------------------------------------------------
| Store
|--------------------------------------------------------------------------
*/

it('serves the whole catalog in one page when per_page is raised', function (): void {
    Pattern::factory()->count(25)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/patterns')
        ->assertOk()->assertJsonCount(20, 'data');

    $this->actingAs($this->admin)->getJson('/api/admin/patterns?per_page=100')
        ->assertOk()
        ->assertJsonCount(25, 'data')
        ->assertJsonPath('meta.last_page', 1);
});

it('rejects a per_page outside the allowed range', function (): void {
    $this->actingAs($this->admin)->getJson('/api/admin/patterns?per_page=999')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['per_page']);
});

it('creates a pattern and derives the slug', function (): void {
    $response = $this->actingAs($this->admin)->postJson('/api/admin/patterns', [
        'pattern_name' => 'Union Find',
        'tier' => 3,
        'description' => 'Grupos conectados.',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.pattern_name', 'Union Find')
        ->assertJsonPath('data.slug', 'union-find')
        ->assertJsonPath('data.tier', 3);

    $this->assertDatabaseHas('patterns', ['slug' => 'union-find', 'tier' => 3]);
});

it('validates pattern creation', function (): void {
    $admin = $this->admin;

    $this->actingAs($admin)->postJson('/api/admin/patterns', [])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name', 'tier']);

    Pattern::factory()->create(['name' => 'Greedy', 'slug' => 'greedy']);
    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'Greedy', 'tier' => 2])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name']);

    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'X', 'tier' => 9])
        ->assertStatus(422)->assertJsonValidationErrors(['tier']);
});

it('rejects a different name that collides on the derived slug', function (): void {
    Pattern::factory()->create(['name' => 'Union Find', 'slug' => 'union-find']);

    // Different name (passes the name-unique rule) but same slug → must be a clean 422, not a 500.
    $this->actingAs($this->admin)->postJson('/api/admin/patterns', ['pattern_name' => 'union find', 'tier' => 3])
        ->assertStatus(422)->assertJsonValidationErrors(['pattern_name']);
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
