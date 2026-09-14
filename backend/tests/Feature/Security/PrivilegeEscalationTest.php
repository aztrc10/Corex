<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Mass assignment / role escalation on register
|--------------------------------------------------------------------------
*/

it('ignores an injected role on register and always creates a regular user', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Sneaky User',
        'username' => 'sneaky',
        'email' => 'sneaky@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
        'is_active' => false,
    ]);

    $response->assertStatus(201)->assertJsonPath('data.role', 'user');

    $this->assertDatabaseHas('users', [
        'email' => 'sneaky@example.com',
        'role' => 'user',
        'is_active' => true,
    ]);
});

/*
|--------------------------------------------------------------------------
| Mass assignment on catalog writes (slug is derived, ids are not honored)
|--------------------------------------------------------------------------
*/

it('derives the pattern slug and ignores an injected slug and id on store', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->postJson('/api/admin/patterns', [
        'id' => 999,
        'pattern_name' => 'Union Find',
        'slug' => 'hacked-slug',
        'tier' => 3,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.slug', 'union-find');

    expect((int) $response->json('data.id'))->not->toBe(999);
    $this->assertDatabaseHas('patterns', ['name' => 'Union Find', 'slug' => 'union-find']);
    $this->assertDatabaseMissing('patterns', ['slug' => 'hacked-slug']);
});

it('derives the problem slug and ignores an injected slug on store', function (): void {
    $admin = User::factory()->admin()->create();
    $pattern = Pattern::factory()->create();

    $response = $this->actingAs($admin)->postJson('/api/admin/problems', [
        'id' => 999,
        'problem_name' => 'Valid Parentheses',
        'slug' => 'hacked-slug',
        'pattern_ids' => [$pattern->id],
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.slug', 'valid-parentheses');

    expect((int) $response->json('data.id'))->not->toBe(999);
    $this->assertDatabaseMissing('problems', ['slug' => 'hacked-slug']);
});

/*
|--------------------------------------------------------------------------
| Regular users cannot mutate the catalog (state must not change)
|--------------------------------------------------------------------------
*/

it('does not let a regular user create, update or delete a pattern', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create(['name' => 'Original', 'slug' => 'original']);

    $this->actingAs($user)->postJson('/api/admin/patterns', ['pattern_name' => 'Injected', 'tier' => 1])
        ->assertStatus(403);
    $this->actingAs($user)->patchJson("/api/admin/patterns/{$pattern->id}", ['pattern_name' => 'Changed'])
        ->assertStatus(403);
    $this->actingAs($user)->deleteJson("/api/admin/patterns/{$pattern->id}")
        ->assertStatus(403);

    $this->assertDatabaseMissing('patterns', ['name' => 'Injected']);
    $this->assertDatabaseHas('patterns', ['id' => $pattern->id, 'name' => 'Original']);
});

it('does not let a regular user create, update or delete a problem', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create(['title' => 'Original', 'slug' => 'original']);
    $pattern->problems()->attach($problem);

    $this->actingAs($user)->postJson('/api/admin/problems', [
        'problem_name' => 'Injected',
        'pattern_ids' => [$pattern->id],
    ])->assertStatus(403);
    $this->actingAs($user)->patchJson("/api/admin/problems/{$problem->id}", ['problem_name' => 'Changed'])
        ->assertStatus(403);
    $this->actingAs($user)->deleteJson("/api/admin/problems/{$problem->id}")
        ->assertStatus(403);

    $this->assertDatabaseMissing('problems', ['title' => 'Injected']);
    $this->assertDatabaseHas('problems', ['id' => $problem->id, 'title' => 'Original']);
});
