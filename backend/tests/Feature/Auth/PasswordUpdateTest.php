<?php

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

/**
 * @return array<string, string>
 */
function passwordChange(string $current = 'current-pass', string $new = 'brand-new-pass'): array
{
    return ['current_password' => $current, 'password' => $new, 'password_confirmation' => $new];
}

it('changes the password, keeps the current session and signs out the others', function (): void {
    Notification::fake();
    $user = User::factory()->create(['password' => 'current-pass']);
    $current = $user->createToken('laptop');
    $other = $user->createToken('phone');

    $this->withToken($current->plainTextToken)->putJson('/api/auth/password', [
        'current_password' => 'current-pass',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])->assertOk()->assertJsonPath('message', 'Tu contraseña se actualizó. Cerramos tus otras sesiones.');

    expect(Hash::check('brand-new-pass', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->pluck('id')->all())->toBe([$current->accessToken->id])
        ->and($other->accessToken->fresh())->toBeNull();
    Notification::assertSentTo($user, PasswordChangedNotification::class);
});

it('rejects a wrong current password or a new password equal to it', function (array $payload, string $field): void {
    $user = User::factory()->create(['password' => 'current-pass']);
    $token = $user->createToken('laptop')->plainTextToken;

    $this->withToken($token)->putJson('/api/auth/password', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors([$field]);

    expect(Hash::check('current-pass', $user->fresh()->password))->toBeTrue();
})->with([
    'wrong current password' => [
        ['current_password' => 'nope-nope', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'],
        'current_password',
    ],
    'same as current' => [
        ['current_password' => 'current-pass', 'password' => 'current-pass', 'password_confirmation' => 'current-pass'],
        'password',
    ],
]);

it('requires authentication to change the password', function (): void {
    $this->putJson('/api/auth/password', [])->assertStatus(401);
});

it('revokes the other sessions on real requests and keeps the current one working', function (): void {
    Notification::fake();
    $user = User::factory()->create(['password' => 'current-pass']);
    $current = $user->createToken('laptop')->plainTextToken;
    $other = $user->createToken('phone')->plainTextToken;

    $this->withToken($current)->putJson('/api/auth/password', passwordChange())->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($other)->getJson('/api/auth/me')->assertStatus(401);
    $this->app['auth']->forgetGuards();
    $this->withToken($current)->getJson('/api/auth/me')->assertOk();
});

it('invalidates a pending reset link and rotates the remember token', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'change@example.com', 'password' => 'current-pass', 'remember_token' => 'old-remember-token']);
    $resetToken = Password::createToken($user);
    $current = $user->createToken('laptop')->plainTextToken;

    $this->withToken($current)->putJson('/api/auth/password', passwordChange())->assertOk();

    expect($user->fresh()->remember_token)->not->toBe('old-remember-token');
    $this->postJson('/api/auth/reset-password', [
        'token' => $resetToken,
        'email' => 'change@example.com',
        'password' => 'attacker-pass',
        'password_confirmation' => 'attacker-pass',
    ])->assertStatus(422);
});

it('queues the notice with the change, so a mail outage does not fail the request', function (): void {
    config(['queue.default' => 'database', 'mail.default' => 'unreachable', 'mail.mailers.unreachable' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1]]);
    $user = User::factory()->create(['email' => 'change@example.com', 'password' => 'current-pass']);
    $current = $user->createToken('laptop')->plainTextToken;

    $this->withToken($current)->putJson('/api/auth/password', passwordChange())->assertOk();

    $command = json_decode(DB::table('jobs')->sole()->payload, true)['data']['command'];
    expect(Crypt::decryptString($command))->toContain(PasswordChangedNotification::class);
});

it('rolls the change back and answers 503 when the notice cannot be queued', function (): void {
    config(['queue.default' => 'database']);
    $user = User::factory()->create(['password' => 'current-pass']);
    $current = $user->createToken('laptop')->plainTextToken;
    $other = $user->createToken('phone');
    Schema::drop('jobs');

    $this->withToken($current)->putJson('/api/auth/password', passwordChange())
        ->assertStatus(503)
        ->assertJsonPath('type', 'https://corex.app/problems/service-unavailable');

    expect(Hash::check('current-pass', $user->fresh()->password))->toBeTrue()
        ->and($other->accessToken->fresh())->not->toBeNull();
});

it('requires the confirmation field explicitly', function (): void {
    $user = User::factory()->create(['password' => 'current-pass']);

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->putJson('/api/auth/password', ['current_password' => 'current-pass', 'password' => 'brand-new-pass'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password_confirmation']);
});

it('throttles password changes after five attempts a minute per user', function (): void {
    $this->freezeTime();
    $user = User::factory()->create(['password' => 'current-pass']);
    $token = $user->createToken('laptop')->plainTextToken;

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->withToken($token)->putJson('/api/auth/password', passwordChange('wrong-pass'))->assertStatus(422);
    }

    $this->withToken($token)->putJson('/api/auth/password', passwordChange('wrong-pass'))
        ->assertStatus(429)
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertJsonPath('title', 'Demasiadas solicitudes')
        ->assertJsonPath('status', 429)
        ->assertJsonPath('retry_after', 60)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.');
});
