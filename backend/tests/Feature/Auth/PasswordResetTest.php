<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('sends a reset link that points at the SPA and answers identically for unknown emails', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'known@example.com']);

    $known = $this->postJson('/api/auth/forgot-password', ['email' => 'known@example.com'])->assertOk()->json();
    $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'ghost@example.com'])->assertOk()->json();

    expect($known)->toBe($unknown);
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        return str_starts_with($notification->toMail($user)->actionUrl, config('app.frontend_url').'/auth/reset-password?token=');
    });
});

it('resets the password, signs out every session and confirms the email', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $user->createToken('laptop');
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])->assertOk()->assertJsonPath('message', 'Tu contraseña se restableció. Ya puedes iniciar sesión.');

    $user->refresh();
    expect(Hash::check('brand-new-pass', $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

it('rejects an invalid token and an unknown email with the same error', function (array $overrides): void {
    $user = User::factory()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', $overrides + [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.token', ['El enlace no es válido o ya expiró.']);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
})->with([
    'invalid token' => [['token' => 'not-a-real-token']],
    'unknown email' => [['email' => 'ghost@example.com']],
]);
