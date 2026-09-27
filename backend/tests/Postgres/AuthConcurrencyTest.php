<?php

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\Process;

/**
 * Opens an independent PostgreSQL session that runs $lockQuery inside a transaction, holds it for
 * $milliseconds, runs $commitQuery and commits. The test resumes only once the lock is held, so its
 * own request must wait for that commit (or give up on it).
 */
function holdLock(string $lockQuery, int $milliseconds, string $commitQuery = 'select 1'): Process
{
    $connection = config('database.connections.pgsql');

    $process = new Process([PHP_BINARY, '-r', <<<'PHP'
        $pdo = new PDO(getenv('LOCK_DSN'), getenv('LOCK_USER'), getenv('LOCK_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->beginTransaction();
        $pdo->query(getenv('LOCK_QUERY'))->fetchAll();
        fwrite(STDOUT, "locked\n");
        usleep((int) getenv('LOCK_MILLISECONDS') * 1000);
        $pdo->exec(getenv('LOCK_COMMIT_QUERY'));
        $pdo->commit();
        PHP], env: [
        'LOCK_DSN' => "pgsql:host={$connection['host']};port={$connection['port']};dbname={$connection['database']}",
        'LOCK_USER' => $connection['username'],
        'LOCK_PASSWORD' => $connection['password'],
        'LOCK_QUERY' => $lockQuery,
        'LOCK_MILLISECONDS' => (string) $milliseconds,
        'LOCK_COMMIT_QUERY' => $commitQuery,
    ]);

    $process->start();
    $process->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'locked'));

    return $process;
}

it('refuses a login that checked the old password once a concurrent reset commits', function (): void {
    $user = User::factory()->create(['email' => 'race@example.com', 'password' => 'old-password']);
    $newHash = Hash::make('reset-password');

    $reset = holdLock(
        "select id from users where id = {$user->id} for update",
        500,
        "update users set password = '{$newHash}' where id = {$user->id}",
    );

    $this->postJson('/api/auth/login', ['email' => 'race@example.com', 'password' => 'old-password'])->assertStatus(401);

    $reset->wait();
    expect($reset->isSuccessful())->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

it('refuses a password change whose session a concurrent reset revoked', function (): void {
    $user = User::factory()->create(['password' => 'current-pass']);
    $token = $user->createToken('laptop')->plainTextToken;
    $newHash = Hash::make('reset-password');

    $reset = holdLock(
        "select id from users where id = {$user->id} for update",
        500,
        "update users set password = '{$newHash}' where id = {$user->id}; delete from personal_access_tokens where tokenable_id = {$user->id}",
    );

    $this->withToken($token)->putJson('/api/auth/password', [
        'current_password' => 'current-pass',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])->assertStatus(401);

    $reset->wait();
    expect(Hash::check('reset-password', $user->fresh()->password))->toBeTrue();
});

it('keeps the first verification date and fires no event when another click wins the race', function (): void {
    $user = User::factory()->unverified()->create();
    $path = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)], absolute: false);
    Event::fake([Verified::class]);

    $otherClick = holdLock(
        "select id from users where id = {$user->id} for update",
        500,
        "update users set email_verified_at = '2026-01-01 00:00:00' where id = {$user->id}",
    );

    $this->getJson($path)->assertOk();

    $otherClick->wait();
    expect($user->fresh()->email_verified_at->toDateTimeString())->toBe('2026-01-01 00:00:00');
    Event::assertNotDispatched(Verified::class);
});

it('rolls back a reset that fails halfway and answers 503', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'reset@example.com', 'password' => 'old-password']);
    $resetToken = Password::createToken($user);
    $session = $user->createToken('laptop');
    DB::statement("set lock_timeout = '300ms'");

    // The account row is free, so the reset gets as far as saving the password before it stalls on
    // the session rows this other connection holds.
    $holder = holdLock("select id from personal_access_tokens where tokenable_id = {$user->id} for update", 5000);

    $this->postJson('/api/auth/reset-password', [
        'token' => $resetToken,
        'email' => 'reset@example.com',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])
        ->assertStatus(503)
        ->assertJsonPath('type', 'https://corex.app/problems/service-unavailable');

    $holder->stop();
    $user->refresh();
    expect(Hash::check('old-password', $user->password))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Password::tokenExists($user, $resetToken))->toBeTrue()
        ->and($session->accessToken->fresh())->not->toBeNull();
});

it('issues a usable link after a concurrent reset finishes consuming the previous token', function (): void {
    $user = User::factory()->create(['email' => 'race@example.com']);
    Password::createToken($user);
    DB::table('password_reset_tokens')->update(['created_at' => now()->subMinutes(2)]);
    Notification::fake();

    $reset = holdLock(
        "select id from users where id = {$user->id} for update",
        1000,
        "delete from password_reset_tokens where email = 'race@example.com'",
    );

    try {
        (new SendPasswordResetLink($user->email))->handle();
        $reset->wait();

        expect($reset->isSuccessful())->toBeTrue();
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user): bool {
            return Password::tokenExists($user, $notification->token);
        });
    } finally {
        $reset->stop();
    }
});
