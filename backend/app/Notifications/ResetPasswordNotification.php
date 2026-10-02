<?php

namespace App\Notifications;

use App\Notifications\Messages\CorexMailMessage;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail(mixed $notifiable): MailMessage
    {
        return (new CorexMailMessage)
            ->subject('Restablece tu contraseña de Corex')
            ->markdown('mail.auth.reset-password', [
                'name' => $notifiable->name,
                'url' => $this->resetUrl($notifiable),
                'expiresInMinutes' => (int) config('auth.passwords.users.expire', 60),
            ]);
    }

    protected function resetUrl(mixed $notifiable): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/auth/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
