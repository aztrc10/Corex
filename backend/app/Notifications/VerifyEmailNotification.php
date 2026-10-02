<?php

namespace App\Notifications;

use App\Notifications\Messages\CorexMailMessage;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * The link that confirms a new account's email.
 *
 * Registration queues it inside its transaction, on the same database connection: the job row commits
 * or rolls back with the account, and an SMTP failure is retried by the worker instead of leaving an
 * account behind an HTTP error. The link is signed when the worker sends it, so it expires from then.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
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

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new CorexMailMessage)
            ->subject('Confirma tu correo en Corex')
            ->markdown('mail.auth.verify-email', [
                'name' => $notifiable->name,
                'url' => $this->verificationUrl($notifiable),
                'expiresInMinutes' => (int) config('auth.verification.expire', 60),
            ]);
    }

    protected function verificationUrl(mixed $notifiable): string
    {
        // Relative signatures remain valid when the SPA reaches the API through a proxy.
        $signed = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())],
            absolute: false,
        );
        parse_str((string) parse_url($signed, PHP_URL_QUERY), $query);

        return rtrim((string) config('app.frontend_url'), '/').'/auth/verify-email?'.http_build_query([
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
            'expires' => $query['expires'] ?? null,
            'signature' => $query['signature'] ?? null,
        ]);
    }
}
