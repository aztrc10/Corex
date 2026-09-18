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
    $this->json($method, $uri)
        ->assertStatus(401)
        ->assertJsonPath('type', 'https://corex.app/problems/unauthenticated')
        ->assertHeader('Content-Type', 'application/problem+json');
})->with([
    'auth logout' => ['post', '/api/auth/logout'],
    'auth me' => ['get', '/api/auth/me'],
    'user overview' => ['get', '/api/user/overview'],
    'user reports index' => ['get', '/api/user/reports'],
    'user reports store' => ['post', '/api/user/reports'],
    'user reports show' => ['get', '/api/user/reports/1'],
    'user patterns index' => ['get', '/api/user/patterns'],
    'user schedule' => ['get', '/api/user/schedule'],
    'overview' => ['get', '/api/admin/overview'],
    'patterns index' => ['get', '/api/admin/patterns'],
    'patterns store' => ['post', '/api/admin/patterns'],
    'patterns show' => ['get', '/api/admin/patterns/1'],
    'patterns update' => ['patch', '/api/admin/patterns/1'],
    'patterns destroy' => ['delete', '/api/admin/patterns/1'],
    'problems index' => ['get', '/api/admin/problems'],
    'problems store' => ['post', '/api/admin/problems'],
    'problems show' => ['get', '/api/admin/problems/1'],
    'problems update' => ['patch', '/api/admin/problems/1'],
    'problems destroy' => ['delete', '/api/admin/problems/1'],
]);

it('returns 401 problem+json when the client sends no Accept header', function (): void {
    $this->get('/api/user/overview')
        ->assertStatus(401)
        ->assertJsonPath('type', 'https://corex.app/problems/unauthenticated')
        ->assertHeader('Content-Type', 'application/problem+json');
});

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
    'problems index' => ['get', '/api/admin/problems'],
    'problems store' => ['post', '/api/admin/problems'],
    'problems show' => ['get', '/api/admin/problems/1'],
    'problems update' => ['patch', '/api/admin/problems/1'],
    'problems destroy' => ['delete', '/api/admin/problems/1'],
]);

/*
|--------------------------------------------------------------------------
| Admin → 403 (problem+json) on every user route (blocked at middleware)
|--------------------------------------------------------------------------
*/

it('forbids an admin from every user route', function (string $method, string $uri): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->json($method, $uri)
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/forbidden')
        ->assertHeader('Content-Type', 'application/problem+json');
})->with([
    'overview' => ['get', '/api/user/overview'],
    'reports index' => ['get', '/api/user/reports'],
    'reports show' => ['get', '/api/user/reports/1'],
    'reports store' => ['post', '/api/user/reports'],
    'roadmap' => ['get', '/api/user/roadmap'],
    'schedule' => ['get', '/api/user/schedule'],
    'patterns index' => ['get', '/api/user/patterns'],
    'patterns show' => ['get', '/api/user/patterns/1'],
    'patterns progress' => ['get', '/api/user/patterns/1/progress'],
    'tiers' => ['get', '/api/user/tiers'],
    'problems index' => ['get', '/api/user/problems'],
    'problems show' => ['get', '/api/user/problems/1'],
]);

/*
|--------------------------------------------------------------------------
| Inactive account → 403 account-inactive (blocked at the role middleware)
|--------------------------------------------------------------------------
| EnsureUserHasRole refuses a deactivated account before checking its role, so it
| is stopped before any FormRequest or model resolution. The policies keep their
| own isActive() check as defense in depth.
*/

it('forbids an inactive user from the user zone and /auth/me', function (string $uri): void {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)->getJson($uri)
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/account-inactive')
        ->assertHeader('Content-Type', 'application/problem+json');
})->with([
    'user overview' => '/api/user/overview',
    'auth me' => '/api/auth/me',
]);

it('lets an inactive user log out to revoke their token', function (): void {
    $user = User::factory()->create(['is_active' => false]);
    $token = $user->createToken('auth')->plainTextToken;

    $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

it('forbids an inactive admin before validation and lookup run', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    $this->actingAs($admin)->postJson('/api/admin/patterns', [])
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/account-inactive');
    $this->actingAs($admin)->getJson('/api/admin/patterns/999999')
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/account-inactive');
});

it('forbids an inactive admin on admin read actions', function (string $method, string $uri): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    $this->actingAs($admin)->json($method, $uri)->assertStatus(403);
})->with([
    'overview' => ['get', '/api/admin/overview'],
    'patterns index' => ['get', '/api/admin/patterns'],
]);

it('forbids an inactive admin from storing a pattern with a valid payload', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    $this->actingAs($admin)->postJson('/api/admin/patterns', ['pattern_name' => 'Union Find', 'tier' => 3])
        ->assertStatus(403);
});

it('forbids an inactive admin on existing admin resources', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => false]);
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    $this->actingAs($admin)->getJson("/api/admin/patterns/{$pattern->id}")->assertStatus(403);
    $this->actingAs($admin)->getJson('/api/admin/problems')->assertStatus(403);
    $this->actingAs($admin)->getJson("/api/admin/problems/{$problem->id}")->assertStatus(403);
});

it('lets an active admin through where an inactive one is blocked', function (): void {
    $admin = User::factory()->admin()->create(['is_active' => true]);

    $this->actingAs($admin)->getJson('/api/admin/overview')->assertOk();
});
