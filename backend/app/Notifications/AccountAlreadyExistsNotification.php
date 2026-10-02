<?php

namespace App\Notifications;

use App\Notifications\Messages\CorexMailMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent instead of a verification email when someone registers with an address that already has an
 * account, so the registration response never reveals whether the account exists.
 *
 * Queued like the verification email, so both registration paths do the same work and a mail outage
 * is retried by the worker instead of failing the request.
 */
class AccountAlreadyExistsNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontend = rtrim((string) config('app.frontend_url'), '/');

        return (new CorexMailMessage)
            ->subject('Ya tienes una cuenta en Corex')
            ->markdown('mail.auth.account-already-exists', [
                'name' => $notifiable->name,
                'url' => $frontend.'/auth/login',
            ]);
    }
}
