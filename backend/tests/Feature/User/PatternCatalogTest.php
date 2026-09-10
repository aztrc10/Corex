<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

/*
|--------------------------------------------------------------------------
| Listing
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to the pattern list', function (): void {
    $this->getJson('/api/user/patterns')->assertStatus(401);
});

it('lists patterns with their recommended problems and the user state', function (): void {
    $pattern = Pattern::factory()->tier(1)->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    $this->actingAs($this->user)->getJson('/api/user/patterns')
        ->assertOk()
        ->assertJsonPath('data.0.id', $pattern->id)
        ->assertJsonPath('data.0.problems.0.id', $problem->id)
        ->assertJsonPath('data.0.state.state', 'review');
});

it('filters the pattern list by tier', function (): void {
    Pattern::factory()->tier(1)->create();
    Pattern::factory()->tier(2)->create();

    $this->actingAs($this->user)->getJson('/api/user/patterns?tier=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tier', 2);
});

it('groups patterns by tier', function (): void {
    Pattern::factory()->tier(1)->create();
    Pattern::factory()->tier(1)->create();
    Pattern::factory()->tier(3)->create();

    $response = $this->actingAs($this->user)->getJson('/api/user/tiers')->assertOk();

    $tiers = collect($response->json('data'));
    expect($tiers->firstWhere('tier', 1)['patterns'])->toHaveCount(2)
        ->and($tiers->firstWhere('tier', 3)['patterns'])->toHaveCount(1);
});

/*
|--------------------------------------------------------------------------
| Catalog detail
|--------------------------------------------------------------------------
*/

it('shows a pattern catalog detail with prerequisites and problems', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'two-pointers']);
    $prereq = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);
    $pattern->problems()->attach($problem);

    // Resolves by slug too.
    $this->actingAs($this->user)->getJson('/api/user/patterns/two-pointers')
        ->assertOk()
        ->assertJsonPath('data.id', $pattern->id)
        ->assertJsonPath('data.prerequisites.0.id', $prereq->id)
        ->assertJsonPath('data.problems.0.id', $problem->id);

    $this->actingAs($this->user)->getJson('/api/user/patterns/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

/*
|--------------------------------------------------------------------------
| Progress detail
|--------------------------------------------------------------------------
*/

it('returns the user FSRS state for a practiced pattern', function (): void {
    $pattern = Pattern::factory()->create();
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 12.4,
    ]);

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.pattern.id', $pattern->id)
        ->assertJsonPath('data.state.state', 'review');
});

it('returns a null state for a pattern the user never practiced', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.pattern.id', $pattern->id)
        ->assertJsonPath('data.state', null);

    $this->actingAs($this->user)->getJson('/api/user/patterns/999999/progress')->assertStatus(404);
});

it('does not leak another user state in progress', function (): void {
    $pattern = Pattern::factory()->create();
    $other = User::factory()->create();
    PatternState::factory()->create([
        'user_id' => $other->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
    ]);

    $this->actingAs($this->user)->getJson("/api/user/patterns/{$pattern->id}/progress")
        ->assertOk()
        ->assertJsonPath('data.state', null); // the current user has no state
});
