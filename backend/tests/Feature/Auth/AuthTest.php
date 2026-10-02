<?php

use App\Models\User;
use App\Notifications\AccountAlreadyExistsNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Register
|--------------------------------------------------------------------------
*/

it('registers a new user without signing in and sends the verification email', function (): void {
    Notification::fake();

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(202)
        ->assertExactJson(['message' => 'Te enviamos un correo para confirmar tu cuenta.', 'data' => null, 'meta' => []]);

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->role)->toBe('user')
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->tokens()->count())->toBe(0);
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

it('answers a registration for an existing email exactly like a new one and warns the owner', function (): void {
    Notification::fake();
    $owner = User::factory()->create(['email' => 'taken@example.com']);
    $payload = ['name' => 'Another User', 'password' => 'password123', 'password_confirmation' => 'password123'];

    $existing = $this->postJson('/api/auth/register', $payload + ['email' => 'taken@example.com', 'username' => 'freshuser']);
    $fresh = $this->postJson('/api/auth/register', $payload + ['email' => 'new@example.com', 'username' => 'otheruser']);

    $existing->assertStatus(202);
    expect($existing->json())->toBe($fresh->json());
    $this->assertDatabaseMissing('users', ['username' => 'freshuser']);
    Notification::assertSentTo($owner, AccountAlreadyExistsNotification::class);
    Notification::assertNotSentTo($owner, VerifyEmailNotification::class);
});

it('rejects a username that is already taken', function (): void {
    User::factory()->create(['username' => 'takenuser']);

    $this->postJson('/api/auth/register', [
        'name' => 'Another User',
        'username' => 'takenuser',
        'email' => 'new@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.username', ['Ese nombre de usuario ya está en uso.']);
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

it('stores the email lowercased and signs in whatever its casing', function (): void {
    Notification::fake();

    $this->postJson('/api/auth/register', [
        'name' => 'Mixed Case',
        'username' => 'mixedcase',
        'email' => 'Mixed.Case@Example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertStatus(202);

    $user = User::where('username', 'mixedcase')->firstOrFail();
    expect($user->email)->toBe('mixed.case@example.com');

    $user->markEmailAsVerified();

    $this->postJson('/api/auth/login', ['email' => 'MIXED.case@example.COM', 'password' => 'password123'])
        ->assertOk()
        ->assertJsonPath('data.email', 'mixed.case@example.com');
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
