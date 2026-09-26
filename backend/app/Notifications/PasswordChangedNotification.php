<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner their password changed, so an unexpected change can be caught and reversed.
 *
 * It is queued inside the password transaction, on the same database connection: the job row
 * commits or rolls back with the change, and an SMTP failure is retried by the worker instead of
 * turning a successful change into an HTTP error.
 */
class PasswordChangedNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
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

        return (new MailMessage)
            ->subject('Tu contraseña de Corex cambió')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('La contraseña de tu cuenta se cambió y cerramos tus otras sesiones abiertas.')
            ->action('Restablecer contraseña', $frontend.'/auth/forgot-password')
            ->line('Si no fuiste tú, restablece tu contraseña de inmediato.');
    }
}
