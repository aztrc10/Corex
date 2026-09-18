<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Brute-force protection (named rate limiters)
|--------------------------------------------------------------------------
*/

it('throttles login after five attempts in a minute', function (): void {
    User::factory()->create([
        'email' => 'target@example.com',
        'password' => 'secret123',
    ]);

    $payload = ['email' => 'target@example.com', 'password' => 'wrong-password'];

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->postJson('/api/auth/login', $payload)->assertStatus(401);
    }

    $this->postJson('/api/auth/login', $payload)
        ->assertStatus(429)
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('throttles register after three attempts in a minute', function (): void {
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->postJson('/api/auth/register', [
            'name' => "User {$attempt}",
            'username' => "user{$attempt}",
            'email' => "user{$attempt}@example.com",
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);
    }

    $this->postJson('/api/auth/register', [
        'name' => 'User 4',
        'username' => 'user4',
        'email' => 'user4@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertStatus(429)
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('throttles authenticated traffic after sixty requests with problem+json', function (): void {
    $this->freezeTime();
    $user = User::factory()->create();

    for ($request = 1; $request <= 60; $request++) {
        $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();
    }

    $this->actingAs($user)->getJson('/api/user/roadmap')
        ->assertStatus(429)
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertJsonPath('title', 'Demasiadas solicitudes')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');
});

/*
|--------------------------------------------------------------------------
| SQL injection safety on the search filters (bound parameters)
|--------------------------------------------------------------------------
*/

it('treats a SQL injection payload as a literal pattern filter', function (): void {
    $admin = User::factory()->admin()->create();
    Pattern::factory()->count(3)->create();

    $this->actingAs($admin)->getJson("/api/admin/patterns?pattern_name=' OR '1'='1")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('treats a SQL injection payload as a literal problem filter', function (): void {
    $admin = User::factory()->admin()->create();
    $pattern = Pattern::factory()->create();
    $pattern->problems()->attach(Problem::factory()->count(3)->create());

    $this->actingAs($admin)->getJson("/api/admin/problems?pattern={$pattern->id}&problem_name=' OR '1'='1")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

/*
|--------------------------------------------------------------------------
| Errors are served as application/problem+json where our code sets it
|--------------------------------------------------------------------------
*/

it('serves problem+json on invalid credentials (401)', function (): void {
    User::factory()->create(['email' => 'known@example.com', 'password' => 'secret123']);

    $this->postJson('/api/auth/login', ['email' => 'known@example.com', 'password' => 'nope'])
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves problem+json on a forbidden admin route (403)', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/admin/patterns')
        ->assertStatus(403)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves problem+json on a missing resource (404)', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->getJson('/api/admin/patterns/999999')
        ->assertStatus(404)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves problem+json on a validation error (422)', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->postJson('/api/admin/patterns', [])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});
