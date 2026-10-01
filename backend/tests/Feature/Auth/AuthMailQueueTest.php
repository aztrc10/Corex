<?php

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\AccountAlreadyExistsNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

dataset('mail endpoints', [
    'forgot password' => ['/api/auth/forgot-password'],
    'resend verification' => ['/api/auth/email/verification-notification'],
]);

beforeEach(function (): void {
    config([
        'queue.default' => 'database',
        'mail.default' => 'unreachable',
        'mail.mailers.unreachable' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1],
    ]);
});

it('answers a neutral 503 for any address when the request cannot be queued', function (string $endpoint): void {
    User::factory()->unverified()->create(['email' => 'known@example.com']);
    Schema::drop('jobs');

    $known = $this->postJson($endpoint, ['email' => 'known@example.com'])
        ->assertStatus(503)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->json();
    $unknown = $this->postJson($endpoint, ['email' => 'ghost@example.com'])->assertStatus(503)->json();

    expect($known)->toBe($unknown)
        ->and($known)->toBe([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ]);
})->with('mail endpoints');

it('sends a usable reset token and emits its event after leaving the issuance transaction', function (): void {
    config(['mail.default' => 'array']);
    $user = User::factory()->create(['email' => 'known@example.com']);
    $transactionLevel = DB::transactionLevel();
    $mailSent = false;
    Event::fake([PasswordResetLinkSent::class]);
    Event::listen(MessageSending::class, function () use ($transactionLevel, &$mailSent): void {
        expect(DB::transactionLevel())->toBe($transactionLevel);
        $mailSent = true;
    });

    (new SendPasswordResetLink($user->email))->handle();

    expect($mailSent)->toBeTrue();
    $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    Event::assertDispatched(PasswordResetLinkSent::class, fn (PasswordResetLinkSent $event): bool => $event->user->is($user));
});

it('does not send or emit an event for an unknown or throttled reset recipient', function (bool $exists): void {
    if ($exists) {
        $user = User::factory()->create(['email' => 'known@example.com']);
        $token = Password::createToken($user);
    }
    Notification::fake();
    Event::fake([PasswordResetLinkSent::class]);

    (new SendPasswordResetLink('known@example.com'))->handle();

    Notification::assertNothingSent();
    Event::assertNotDispatched(PasswordResetLinkSent::class);
    if ($exists) {
        expect(Password::tokenExists($user, $token))->toBeTrue();
    } else {
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
})->with(['unknown' => false, 'throttled' => true]);

it('sends the token the broker persisted for the recipient', function (): void {
    $user = User::factory()->create(['email' => 'known@example.com']);
    Notification::fake();

    (new SendPasswordResetLink($user->email))->handle();

    Notification::assertSentTo($user, ResetPasswordNotification::class, fn (ResetPasswordNotification $notification): bool => Password::tokenExists($user, $notification->token));
});

it('stores the queued request encrypted', function (string $endpoint): void {
    $this->postJson($endpoint, ['email' => 'known@example.com'])->assertSuccessful();

    expect(DB::table('jobs')->sole()->payload)->not->toContain('known@example.com');
})->with('mail endpoints');

it('retries a failed send after 60 and 300 seconds, then records the failure without the address', function (string $endpoint): void {
    User::factory()->unverified()->create(['email' => 'known@example.com']);
    $this->freezeTime();

    $this->postJson($endpoint, ['email' => 'known@example.com'])->assertSuccessful();

    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
    expect(DB::table('jobs')->sole())
        ->attempts->toBe(1)
        ->available_at->toBe(now()->addSeconds(60)->getTimestamp());

    $this->travel(60)->seconds();
    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
    expect(DB::table('jobs')->sole())
        ->attempts->toBe(2)
        ->available_at->toBe(now()->addSeconds(300)->getTimestamp());

    $this->travel(300)->seconds();
    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->sole()->payload)->not->toContain('known@example.com');
})->with('mail endpoints');

/**
 * @return array<string, string>
 */
function registrationPayload(string $email, string $username = 'newuser'): array
{
    return [
        'name' => 'New User',
        'username' => $username,
        'email' => $email,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];
}

dataset('registration emails', [
    'new address' => ['new@example.com', VerifyEmailNotification::class],
    'existing address' => ['taken@example.com', AccountAlreadyExistsNotification::class],
]);

it('queues the registration email, so a mail outage does not fail the registration', function (string $email, string $notification): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/auth/register', registrationPayload($email))->assertStatus(202);

    $this->assertDatabaseHas('users', ['email' => $email]);
    $command = json_decode(DB::table('jobs')->sole()->payload, true)['data']['command'];
    expect(Crypt::decryptString($command))->toContain($notification);
})->with('registration emails');

it('answers the same neutral 503 and creates no account when the registration email cannot be queued', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);
    Schema::drop('jobs');

    $existing = $this->postJson('/api/auth/register', registrationPayload('taken@example.com', 'freshuser'))
        ->assertStatus(503)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->json();
    $fresh = $this->postJson('/api/auth/register', registrationPayload('new@example.com', 'otheruser'))->assertStatus(503)->json();

    expect($existing)->toBe($fresh)
        ->and($fresh)->toBe([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ]);
    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    $this->assertDatabaseMissing('users', ['username' => 'freshuser']);
});

it('retries a failed registration email after 60 and 300 seconds, then records the failure', function (string $email): void {
    User::factory()->create(['email' => 'taken@example.com']);
    $this->freezeTime();

    $this->postJson('/api/auth/register', registrationPayload($email))->assertStatus(202);

    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
    expect(DB::table('jobs')->sole())
        ->attempts->toBe(1)
        ->available_at->toBe(now()->addSeconds(60)->getTimestamp());

    $this->travel(60)->seconds();
    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
    expect(DB::table('jobs')->sole())
        ->attempts->toBe(2)
        ->available_at->toBe(now()->addSeconds(300)->getTimestamp());

    $this->travel(300)->seconds();
    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0);
    $this->assertDatabaseCount('failed_jobs', 1);
})->with('registration emails');
