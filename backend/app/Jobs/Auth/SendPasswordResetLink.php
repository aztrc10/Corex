<?php

namespace App\Jobs\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * Queued before the account is looked up, so the HTTP response takes the same path whether or not
 * the email is registered. The worker resolves the account and lets the broker send the link.
 */
class SendPasswordResetLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $email) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    /**
     * Token issuance shares the account lock with password changes and resets. Mail is sent after
     * committing, so a slow transport never holds the lock needed by login or reset requests.
     */
    public function handle(): void
    {
        $delivery = DB::transaction(function (): ?array {
            $user = User::where('email', $this->email)->lockForUpdate()->first();

            if (! $user) {
                return null;
            }

            $delivery = null;
            Password::sendResetLink(['email' => $user->email], function (User $user, string $token) use (&$delivery): void {
                $delivery = [$user, $token];
            });

            return $delivery;
        });

        if ($delivery === null) {
            return;
        }

        [$user, $token] = $delivery;
        $user->sendPasswordResetNotification($token);
        event(new PasswordResetLinkSent($user));
    }
}
