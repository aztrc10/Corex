<?php

namespace App\Notifications\Messages;

use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mime\Email;

/**
 * A mail message that carries the Corex logo as an inline attachment.
 *
 * The theme header references it as `cid:corex-logo`, so the logo shows even when the client blocks
 * remote images or the frontend URL is not public.
 */
class CorexMailMessage extends MailMessage
{
    public const LOGO_CID = 'corex-logo';

    public function __construct()
    {
        $this->withSymfonyMessage(fn (Email $email) => $email->embedFromPath(
            resource_path('images/email-logo.png'),
            self::LOGO_CID,
            'image/png',
        ));
    }
}
