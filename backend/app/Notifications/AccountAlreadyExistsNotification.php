<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent instead of a verification email when someone registers with an address that already has an
 * account, so the registration response never reveals whether the account exists.
 */
class AccountAlreadyExistsNotification extends Notification
{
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

        return (new MailMessage)
            ->subject('Ya tienes una cuenta en Corex')
            ->markdown('mail.auth.account-already-exists', [
                'name' => $notifiable->name,
                'url' => $frontend.'/auth/login',
            ]);
    }
}
