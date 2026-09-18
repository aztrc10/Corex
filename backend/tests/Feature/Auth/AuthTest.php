<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Register
|--------------------------------------------------------------------------
*/

it('registers a new user', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'name', 'username', 'email', 'role', 'last_login_at', 'created_at'],
            'meta' => ['token', 'expires_at', 'expires_in_minutes'],
        ])
        ->assertJsonPath('data.email', 'test@example.com')
        ->assertJsonPath('data.username', 'testuser')
        ->assertJsonPath('data.role', 'user');

    $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'user']);
});

it('rejects duplicate email on register', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Another User',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('rejects duplicate username on register', function (): void {
    User::factory()->create(['username' => 'takenuser']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Another User',
        'username' => 'takenuser',
        'email' => 'new@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['username']);
});

it('rejects register with missing fields', function (): void {
    $response = $this->postJson('/api/auth/register', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'username', 'email', 'password']);
});

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/

it('logs in with valid credentials', function (): void {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret123',
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'secret123',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'name', 'email', 'role'],
            'meta' => ['token', 'expires_at', 'expires_in_minutes'],
        ])
        ->assertJsonPath('data.email', 'user@example.com');
});

it('updates last_login_at on successful login', function (): void {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret123',
        'last_login_at' => null,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'secret123',
    ])->assertOk();

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects login with wrong password', function (): void {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret123',
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(401)
        ->assertJsonPath('title', 'Credenciales inválidas')
        ->assertJsonPath('detail', 'Las credenciales no son correctas.');
});

it('rejects login with non-existent email', function (): void {
    $response = $this->postJson('/api/auth/login', [
        'email' => 'nobody@example.com',
        'password' => 'whatever',
    ]);

    $response->assertStatus(401);
});

/*
|--------------------------------------------------------------------------
| Same-device token revocation
|--------------------------------------------------------------------------
*/

it('rejects login for a deactivated account with 403 and issues no token', function (): void {
    $user = User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => 'secret123',
        'is_active' => false,
    ]);

    $this->postJson('/api/auth/login', ['email' => 'inactive@example.com', 'password' => 'secret123'])
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/account-inactive')
        ->assertJsonPath('detail', 'Tu cuenta está desactivada. Contacta a un administrador.')
        ->assertJsonMissingPath('meta.token');

    expect($user->tokens()->count())->toBe(0);
});

it('revokes the previous token when logging in from the same device', function (): void {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret123',
    ]);

    $payload = [
        'email' => 'user@example.com',
        'password' => 'secret123',
        'device_name' => 'iphone-azael',
    ];

    $this->postJson('/api/auth/login', $payload)->assertOk();
    $this->postJson('/api/auth/login', $payload)->assertOk();

    expect($user->tokens()->count())->toBe(1)
        ->and($user->tokens()->first()->name)->toBe('iphone-azael');
});

it('keeps separate tokens for different devices', function (): void {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret123',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'secret123',
        'device_name' => 'iphone-azael',
    ])->assertOk();

    $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'secret123',
        'device_name' => 'macbook-azael',
    ])->assertOk();

    expect($user->tokens()->count())->toBe(2);
});

/*
|--------------------------------------------------------------------------
| Me
|--------------------------------------------------------------------------
*/

it('returns authenticated user', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/auth/me');

    $response->assertOk()
        ->assertJsonStructure(['data' => ['id', 'name', 'username', 'email', 'role', 'last_login_at', 'created_at']])
        ->assertJsonPath('data.id', $user->id);
});

it('rejects unauthenticated access to me', function (): void {
    $response = $this->getJson('/api/auth/me');

    $response->assertStatus(401);
});

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

it('logs out and invalidates token', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('auth')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/auth/logout');

    $response->assertOk()
        ->assertJsonPath('message', 'Sesión cerrada correctamente.');

    expect($user->tokens()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Roles
|--------------------------------------------------------------------------
*/

it('creates admin users via factory', function (): void {
    $admin = User::factory()->admin()->create();

    expect($admin->role)->toBe('admin')
        ->and($admin->hasRole('admin'))->toBeTrue()
        ->and($admin->hasRole('user'))->toBeFalse();
});
