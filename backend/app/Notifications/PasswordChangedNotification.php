<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner their password changed, so an unexpected change can be caught and reversed.
 */
class PasswordChangedNotification extends Notification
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
            ->subject('Tu contraseña de Corex cambió')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('La contraseña de tu cuenta se cambió y cerramos tus otras sesiones abiertas.')
            ->action('Restablecer contraseña', $frontend.'/auth/forgot-password')
            ->line('Si no fuiste tú, restablece tu contraseña de inmediato.');
    }
}
