<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Token lifecycle
|--------------------------------------------------------------------------
*/

it('rejects a token that was revoked by logout', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('device')->plainTextToken;

    $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

    // The auth guard caches the resolved user within a single test; a real HTTP
    // request would be fresh, so flush it to exercise the token check again.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/auth/me')->assertStatus(401);
});

it('rejects an expired token', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('device', ['*'], now()->subMinute())->plainTextToken;

    $this->withToken($token)->getJson('/api/auth/me')->assertStatus(401);
});

it('isolates identity per token', function (): void {
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $tokenA = $alice->createToken('device')->plainTextToken;
    $tokenB = $bob->createToken('device')->plainTextToken;

    $this->withToken($tokenA)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $alice->id);

    // Flush the cached guard user so the second token is resolved on its own.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenB)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $bob->id);
});

/*
|--------------------------------------------------------------------------
| Secret leakage
|--------------------------------------------------------------------------
*/

it('never leaks password or remember_token in auth responses', function (): void {
    $register = $this->postJson('/api/auth/register', [
        'name' => 'Leak Check',
        'username' => 'leakcheck',
        'email' => 'leak@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertStatus(202);

    $register->assertJsonPath('data', null);
    User::where('email', 'leak@example.com')->update(['email_verified_at' => now()]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'leak@example.com',
        'password' => 'password123',
    ])->assertOk();

    $login->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.remember_token');

    $token = $login->json('meta.token');
    $me = $this->withToken($token)->getJson('/api/auth/me')->assertOk();

    $me->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.remember_token');
});

/*
|--------------------------------------------------------------------------
| No user enumeration on login
|--------------------------------------------------------------------------
*/

it('returns an identical 401 body for wrong password and unknown email', function (): void {
    User::factory()->create([
        'email' => 'known@example.com',
        'password' => 'secret123',
    ]);

    $wrongPassword = $this->postJson('/api/auth/login', [
        'email' => 'known@example.com',
        'password' => 'not-the-password',
    ])->assertStatus(401);

    $unknownEmail = $this->postJson('/api/auth/login', [
        'email' => 'ghost@example.com',
        'password' => 'not-the-password',
    ])->assertStatus(401);

    expect($unknownEmail->json())->toBe($wrongPassword->json());
});
