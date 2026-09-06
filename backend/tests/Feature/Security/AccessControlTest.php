<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Unauthenticated access → 401 on every protected route
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to every protected route', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertStatus(401);
})->with([
    'auth logout' => ['post', '/api/auth/logout'],
    'auth me' => ['get', '/api/auth/me'],
    'overview' => ['get', '/api/admin/overview'],
    'patterns index' => ['get', '/api/admin/patterns'],
    'patterns store' => ['post', '/api/admin/patterns'],
    'patterns show' => ['get', '/api/admin/patterns/1'],
    'patterns update' => ['patch', '/api/admin/patterns/1'],
    'patterns destroy' => ['delete', '/api/admin/patterns/1'],
    'problems index' => ['get', '/api/admin/patterns/1/problems'],
    'problems store' => ['post', '/api/admin/patterns/1/problems'],
    'problems show' => ['get', '/api/admin/problems/1'],
    'problems update' => ['patch', '/api/admin/problems/1'],
    'problems destroy' => ['delete', '/api/admin/problems/1'],
]);

/*
|--------------------------------------------------------------------------
| Regular user → 403 (problem+json) on every admin route (blocked at middleware)
|--------------------------------------------------------------------------
*/

it('forbids a regular user from every admin route', function (string $method, string $uri): void {
    $user = User::factory()->create();

    $this->actingAs($user)->json($method, $uri)
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/forbidden')
        ->assertHeader('Content-Type', 'application/problem+json');
})->with([
    'overview' => ['get', '/api/admin/overview'],
    'patterns index' => ['get', '/api/admin/patterns'],
    'patterns store' => ['post', '/api/admin/patterns'],
    'patterns show' => ['get', '/api/admin/patterns/1'],
    'patterns update' => ['patch', '/api/admin/patterns/1'],
    'patterns destroy' => ['delete', '/api/admin/patterns/1'],
    'problems index' => ['get', '/api/admin/patterns/1/problems'],
    'problems store' => ['post', '/api/admin/patterns/1/problems'],
    'problems show' => ['get', '/api/admin/problems/1'],
    'problems update' => ['patch', '/api/admin/problems/1'],
    'problems destroy' => ['delete', '/api/admin/problems/1'],
]);

/*
|--------------------------------------------------------------------------
| Inactive admin → 403 (blocked at the policy via isActive())
|--------------------------------------------------------------------------
| The role:admin middleware only checks hasRole(), so an inactive admin passes
| it; the isActive() gate lives in the policies. These cover both code paths:
| authorize-first actions (overview, index) and resolve-first actions (show).
*/

it('forbids an inactive admin on authorize-first read actions', function (string $method, string $uri): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    $this->actingAs($admin)->json($method, $uri)->assertStatus(403);
})->with([
    'overview' => ['get', '/api/admin/overview'],
    'patterns index' => ['get', '/api/admin/patterns'],
]);

it('forbids an inactive admin from storing a pattern with a valid payload', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    // A valid body passes FormRequest validation so the request reaches the isActive() gate.
    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'Union Find', 'tier' => 3])
        ->assertStatus(403);
});

it('forbids an inactive admin on resolve-first actions of existing resources', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    // These actions resolve the model first; with a real resource they reach the isActive() gate.
    $this->actingAs($admin)->getJson("/api/admin/patterns/{$pattern->id}")->assertStatus(403);
    $this->actingAs($admin)->getJson("/api/admin/patterns/{$pattern->id}/problems")->assertStatus(403);
    $this->actingAs($admin)->getJson("/api/admin/problems/{$problem->id}")->assertStatus(403);
});

it('lets an active admin through where an inactive one is blocked', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => true]);

    $this->actingAs($admin)->getJson('/api/admin/overview')->assertOk();
});
