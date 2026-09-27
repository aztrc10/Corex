<?php

use App\Jobs\Auth\SendVerificationLink;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

function verificationPath(User $user, ?string $email = null, int $minutes = 60): string
{
    return URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes($minutes),
        ['id' => $user->id, 'hash' => sha1($email ?? $user->email)],
        absolute: false,
    );
}

/*
|--------------------------------------------------------------------------
| Verify
|--------------------------------------------------------------------------
*/

it('verifies the email from the link the SPA receives by mail', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $user->sendEmailVerificationNotification();

    $link = null;
    Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) use ($user, &$link): bool {
        $link = $notification->toMail($user)->viewData['url'];

        return true;
    });

    expect($link)->toStartWith(config('app.frontend_url').'/auth/verify-email?');
    parse_str(parse_url($link, PHP_URL_QUERY), $query);

    $this->getJson("/api/auth/email/verify/{$query['id']}/{$query['hash']}?expires={$query['expires']}&signature={$query['signature']}")
        ->assertOk()
        ->assertJsonPath('message', 'Tu correo quedó confirmado. Ya puedes iniciar sesión.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('is idempotent for an already verified account', function (): void {
    $user = User::factory()->create();

    $this->getJson(verificationPath($user))->assertOk();
});

it('records the verification once: a repeated click keeps the date and fires no second event', function (): void {
    $user = User::factory()->unverified()->create();
    $path = verificationPath($user);
    Event::fake([Verified::class]);

    $this->getJson($path)->assertOk()->assertExactJson([
        'message' => 'Tu correo quedó confirmado. Ya puedes iniciar sesión.',
        'data' => null,
        'meta' => [],
    ]);
    $verifiedAt = $user->fresh()->email_verified_at;

    $this->travel(5)->minutes();
    $this->getJson($path)->assertOk();

    expect($user->fresh()->email_verified_at->equalTo($verifiedAt))->toBeTrue();
    Event::assertDispatchedTimes(Verified::class, 1);
});

it('rejects a tampered, foreign or expired verification link with problem+json', function (string $case): void {
    $this->freezeTime();
    config(['auth.verification.expire' => 1]);
    $user = User::factory()->unverified()->create();
    $link = (new VerifyEmailNotification)->toMail($user)->viewData['url'];
    parse_str(parse_url($link, PHP_URL_QUERY), $query);
    $generatedPath = "/api/auth/email/verify/{$query['id']}/{$query['hash']}?expires={$query['expires']}&signature={$query['signature']}";

    $path = match ($case) {
        'unsigned' => "/api/auth/email/verify/{$user->id}/".sha1($user->email),
        'foreign' => verificationPath($user, 'someone@else.com'),
        'expired' => $generatedPath,
        'altered signature' => preg_replace_callback('/signature=([a-f0-9])/', fn (array $match): string => 'signature='.($match[1] === 'a' ? 'b' : 'a'), $generatedPath),
    };

    if ($case === 'expired') {
        $this->travel(2)->minutes();
    }

    $this->getJson($path)
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/invalid-link')
        ->assertHeader('Content-Type', 'application/problem+json');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
})->with(['unsigned', 'foreign', 'expired', 'altered signature']);

/*
|--------------------------------------------------------------------------
| Unverified accounts
|--------------------------------------------------------------------------
*/

it('refuses to issue a token to an unverified account after the correct password', function (): void {
    User::factory()->unverified()->create(['email' => 'new@example.com', 'password' => 'secret123']);

    $this->postJson('/api/auth/login', ['email' => 'new@example.com', 'password' => 'secret123'])
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/email-not-verified')
        ->assertJsonMissingPath('meta.token');

    expect(User::first()->tokens()->count())->toBe(0);
});

it('refuses a live token of an unverified account on protected routes', function (): void {
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('legacy')->plainTextToken;

    $this->withToken($token)->getJson('/api/auth/me')
        ->assertStatus(403)
        ->assertJsonPath('type', 'https://corex.app/problems/email-not-verified');
});

/*
|--------------------------------------------------------------------------
| Resend
|--------------------------------------------------------------------------
*/

it('resends the verification email only to an existing unverified account, answering identically', function (): void {
    Notification::fake();
    $unverified = User::factory()->unverified()->create(['email' => 'pending@example.com']);
    $verified = User::factory()->create(['email' => 'done@example.com']);

    $responses = collect(['pending@example.com', 'done@example.com', 'ghost@example.com'])
        ->map(fn (string $email) => $this->postJson('/api/auth/email/verification-notification', ['email' => $email])
            ->assertStatus(202)
            ->json());

    expect($responses->unique()->count())->toBe(1);
    Notification::assertSentTo($unverified, VerifyEmailNotification::class);
    Notification::assertNotSentTo($verified, VerifyEmailNotification::class);
});

it('queues the resend before looking up the account, identically for any address', function (): void {
    Queue::fake([SendVerificationLink::class]);
    User::factory()->unverified()->create(['email' => 'pending@example.com']);

    $known = $this->postJson('/api/auth/email/verification-notification', ['email' => 'pending@example.com'])->assertStatus(202)->json();
    $unknown = $this->postJson('/api/auth/email/verification-notification', ['email' => 'ghost@example.com'])->assertStatus(202)->json();

    expect($known)->toBe($unknown);
    Queue::assertPushed(SendVerificationLink::class, 2);
    Queue::assertPushed(SendVerificationLink::class, fn (SendVerificationLink $job): bool => $job->email === 'ghost@example.com');
});
