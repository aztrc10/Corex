<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to a pattern problems index', function (): void {
    $pattern = Pattern::factory()->create();

    $this->getJson("/api/admin/patterns/{$pattern->id}/problems")->assertStatus(401);
});

it('forbids regular users from managing problems', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->getJson("/api/admin/patterns/{$pattern->id}/problems")->assertStatus(403);
    $this->actingAs($user)->postJson("/api/admin/patterns/{$pattern->id}/problems", [])->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| Nested index
|--------------------------------------------------------------------------
*/

it('lists the problems of a pattern and filters by name', function (): void {
    $pattern = Pattern::factory()->create();
    $binary = Problem::factory()->create(['title' => 'Binary Search', 'slug' => 'binary-search']);
    $twoSum = Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);
    $pattern->problems()->attach([$binary->id, $twoSum->id]);
    // A problem in another pattern must not leak.
    Pattern::factory()->hasProblems(1)->create();

    $this->actingAs($this->admin)->getJson("/api/admin/patterns/{$pattern->id}/problems")
        ->assertOk()->assertJsonCount(2, 'data');

    // Case-insensitive match: "BINARY" must find "Binary Search".
    $this->actingAs($this->admin)->getJson("/api/admin/patterns/{$pattern->id}/problems?problem_name=BINARY")
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.problem_name', 'Binary Search');
});

it('resolves the nested index by pattern slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'hashmap-hashset']);
    $pattern->problems()->attach(Problem::factory()->create());

    $this->actingAs($this->admin)->getJson('/api/admin/patterns/hashmap-hashset/problems')
        ->assertOk()->assertJsonCount(1, 'data');
});

it('404s the nested index when the pattern is missing', function (): void {
    $this->actingAs($this->admin)->getJson('/api/admin/patterns/999999/problems')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

/*
|--------------------------------------------------------------------------
| Nested store (create + link)
|--------------------------------------------------------------------------
*/

it('creates a problem and links it to the pattern', function (): void {
    $pattern = Pattern::factory()->create();

    $response = $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/problems", [
        'problem_name' => 'Valid Parentheses',
        'url' => 'https://leetcode.com/problems/valid-parentheses/',
        'difficulty' => 'easy',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.problem_name', 'Valid Parentheses')
        ->assertJsonPath('data.slug', 'valid-parentheses');

    $problemId = $response->json('data.id');
    $this->assertDatabaseHas('pattern_problem', [
        'pattern_id' => $pattern->id,
        'problem_id' => $problemId,
    ]);
});

it('404s the nested store when the pattern is missing', function (): void {
    $this->actingAs($this->admin)->postJson('/api/admin/patterns/999999/problems', [
        'problem_name' => 'Whatever',
    ])->assertStatus(404);
});

it('rejects a duplicate problem title on store', function (): void {
    $pattern = Pattern::factory()->create();
    Problem::factory()->create(['title' => 'Two Sum', 'slug' => 'two-sum']);

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/problems", [
        'problem_name' => 'Two Sum',
    ])->assertStatus(422)->assertJsonValidationErrors(['problem_name']);
});

it('validates difficulty on store', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/problems", [
        'problem_name' => 'Some Problem',
        'difficulty' => 'impossible',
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
