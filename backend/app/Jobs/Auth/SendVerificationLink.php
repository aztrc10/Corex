<?php

namespace App\Jobs\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Queued before the account is looked up, so the HTTP response takes the same path whether or not
 * the email is registered. The worker only sends to an existing, still unverified account.
 */
class SendVerificationLink implements ShouldBeEncrypted, ShouldQueue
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
     * Sends right away: this already runs on the worker, so queueing the notification again would only
     * add a second job with its own retry budget.
     */
    public function handle(): void
    {
        $user = User::where('email', $this->email)->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $user->notifyNow(new VerifyEmailNotification);
        }
    }
}
