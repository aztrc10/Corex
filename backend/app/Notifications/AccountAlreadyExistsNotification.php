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
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('Alguien intentó crear una cuenta de Corex con tu correo, pero ya tienes una.')
            ->action('Iniciar sesión', $frontend.'/auth/login')
            ->line('Si olvidaste tu contraseña, puedes restablecerla desde la pantalla de inicio de sesión. Si no fuiste tú, ignora este correo.');
    }
}
