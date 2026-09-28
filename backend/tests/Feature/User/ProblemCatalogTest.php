<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

it('rejects unauthenticated access to a problem detail', function (): void {
    $problem = Problem::factory()->create();

    $this->getJson("/api/user/problems/{$problem->id}")->assertStatus(401);
});

it('shows a problem with its description, patterns and their prerequisites', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);

    $problem = Problem::factory()->create([
        'slug' => 'two-sum',
        'description' => 'Encuentra dos números que sumen el objetivo.',
    ]);
    $pattern->problems()->attach($problem);

    $this->actingAs($user)->getJson('/api/user/problems/two-sum')
        ->assertOk()
        ->assertJsonPath('data.id', $problem->id)
        ->assertJsonPath('data.description', 'Encuentra dos números que sumen el objetivo.')
        ->assertJsonPath('data.patterns.0.id', $pattern->id)
        ->assertJsonPath('data.patterns.0.prerequisites.0.id', $prereq->id);
});

it('404s a missing problem', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/problems/999999')
        ->assertStatus(404)
        ->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

it('uses a numeric route key as an id even when another problem has that slug', function (): void {
    $user = User::factory()->create();
    $byId = Problem::factory()->create();
    Problem::factory()->create(['slug' => (string) $byId->id]);

    $this->actingAs($user)->getJson("/api/user/problems/{$byId->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $byId->id);
});
