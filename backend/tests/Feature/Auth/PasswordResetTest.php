<?php

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function resetPayload(string $token, array $overrides = []): array
{
    return $overrides + [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ];
}

it('sends a usable reset link to the SPA and answers identically for unknown emails', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'known+practice@example.com']);

    $known = $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk()->json();
    $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'ghost@example.com'])->assertOk()->json();

    expect($known)->toBe($unknown);
    $link = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user, &$link): bool {
        $link = $notification->toMail($user)->viewData['url'];

        return true;
    });
    expect($link)->toStartWith(rtrim(config('app.frontend_url'), '/').'/auth/reset-password?token=');
    parse_str(parse_url($link, PHP_URL_QUERY), $query);
    expect($query['email'])->toBe('known+practice@example.com');

    $this->postJson('/api/auth/reset-password', resetPayload($query['token'], ['email' => $query['email']]))->assertOk();

    expect(Hash::check('brand-new-pass', $user->fresh()->password))->toBeTrue();
});

it('sends the reset link whatever the casing of the email', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'known@example.com']);

    $this->postJson('/api/auth/forgot-password', ['email' => 'Known@Example.com'])->assertOk();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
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
    'well-formed but unknown token' => [['token' => str_repeat('a', 64)]],
    'token as an array' => [['token' => ['a']]],
    'unknown email' => [['email' => 'ghost@example.com']],
]);

it('queues the reset link before looking up the account, identically for any address', function (): void {
    Queue::fake([SendPasswordResetLink::class]);
    User::factory()->create(['email' => 'known@example.com']);

    $known = $this->postJson('/api/auth/forgot-password', ['email' => 'known@example.com'])->assertOk()->json();
    $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'ghost@example.com'])->assertOk()->json();

    expect($known)->toBe($unknown);
    Queue::assertPushed(SendPasswordResetLink::class, 2);
    Queue::assertPushed(SendPasswordResetLink::class, fn (SendPasswordResetLink $job): bool => $job->email === 'ghost@example.com');
});

it('refuses an expired, reused or superseded token and one issued for another account', function (string $case): void {
    $user = User::factory()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $token = Password::createToken($user);

    $email = 'reset@example.com';
    match ($case) {
        'expired' => $this->travel(61)->minutes(),
        'reused' => $this->postJson('/api/auth/reset-password', resetPayload($token, ['password' => 'first-new-pass', 'password_confirmation' => 'first-new-pass']))->assertOk(),
        'superseded' => Password::createToken($user),
        'another account' => $email = User::factory()->create(['email' => 'other@example.com'])->email,
    };

    $this->postJson('/api/auth/reset-password', resetPayload($token, ['email' => $email]))
        ->assertStatus(422)
        ->assertJsonPath('errors.token', ['El enlace no es válido o ya expiró.']);

    expect(Hash::check('brand-new-pass', $user->fresh()->password))->toBeFalse();
})->with(['expired', 'reused', 'superseded', 'another account']);

it('requires the confirmation field explicitly', function (): void {
    $user = User::factory()->create(['email' => 'reset@example.com']);

    $this->postJson('/api/auth/reset-password', collect(resetPayload(Password::createToken($user)))->except('password_confirmation')->all())
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password_confirmation']);
});

it('rejects every token issued before the reset on real requests', function (): void {
    $user = User::factory()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $laptop = $user->createToken('laptop')->plainTextToken;
    $phone = $user->createToken('phone')->plainTextToken;

    $this->postJson('/api/auth/reset-password', resetPayload(Password::createToken($user)))->assertOk();

    foreach ([$laptop, $phone] as $oldToken) {
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/auth/me')->assertStatus(401);
    }
});

it('confirms an unverified email once, keeps an existing date and always reports the reset', function (bool $wasVerified): void {
    $verifiedAt = now()->subYear()->startOfSecond();
    $user = User::factory()->create(['email' => 'reset@example.com', 'email_verified_at' => $wasVerified ? $verifiedAt : null]);
    $token = Password::createToken($user);
    Event::fake([Verified::class, PasswordReset::class]);

    $this->postJson('/api/auth/reset-password', resetPayload($token))->assertOk();

    $user->refresh();
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->email_verified_at->equalTo($verifiedAt))->toBe($wasVerified);
    Event::assertDispatchedTimes(Verified::class, $wasVerified ? 0 : 1);
    Event::assertDispatchedTimes(PasswordReset::class, 1);
})->with(['already verified' => true, 'unverified' => false]);

it('rolls the whole reset back and answers 503 when it cannot be stored', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $token = Password::createToken($user);
    Schema::drop('personal_access_tokens');

    $this->postJson('/api/auth/reset-password', resetPayload($token))
        ->assertStatus(503)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://corex.app/problems/service-unavailable');

    $user->refresh();
    expect(Hash::check('old-password', $user->password))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Password::tokenExists($user, $token))->toBeTrue();
});
