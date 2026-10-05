<?php

use App\Models\User;
use App\Notifications\AccountAlreadyExistsNotification;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Mail;

it('delivers the auth email with its subject, recipient, inline logo and Spanish HTML and text content', function (Closure $notification, string $subject, string $button, string $content, string $path): void {
    $this->freezeTime();
    config([
        'mail.default' => 'array',
        'app.frontend_url' => 'https://corex.example/',
        'auth.verification.expire' => 17,
        'auth.passwords.users.expire' => 23,
    ]);
    $user = User::factory()->make(['id' => 101, 'name' => 'Álvaro', 'email' => 'alvaro+practice@example.com']);

    $user->notifyNow($notification());

    $email = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($email->getSubject())->toBe($subject)
        ->and($email->getTo())->toHaveCount(1)
        ->and($email->getTo()[0]->getAddress())->toBe('alvaro+practice@example.com');
    expect($email->getHtmlBody())->toContain('¡Hola, Álvaro!', $button, $content, 'href="https://corex.example'.$path)
        ->toContain('href="https://corex.example/"', 'src="cid:corex-logo"', '¿El botón no funciona? Copia y pega este enlace en tu navegador:')
        ->not->toContain('Regards')->not->toContain('trouble clicking')->not->toContain('All rights reserved')
        ->and($email->getTextBody())->toContain('¡Hola, Álvaro!', $button, $content, 'https://corex.example'.$path)
        ->not->toContain('Regards')->not->toContain('All rights reserved');
    $logo = collect($email->getAttachments())->sole();
    expect($logo->getName())->toBe('corex-logo')
        ->and($logo->getDisposition())->toBe('inline');
})->with([
    'verify email' => [
        fn () => new VerifyEmailNotification,
        'Confirma tu correo en Corex',
        'Confirmar correo',
        'El enlace vence en 17 minutos. Si no creaste esta cuenta, ignora este correo.',
        '/auth/verify-email?',
    ],
    'reset password' => [
        fn () => new ResetPasswordNotification('test-token'),
        'Restablece tu contraseña de Corex',
        'Restablecer contraseña',
        'El enlace vence en 23 minutos. Si no lo pediste, ignora este correo.',
        '/auth/reset-password?token=test-token',
    ],
    'password changed' => [
        fn () => new PasswordChangedNotification,
        'Tu contraseña de Corex cambió',
        'Restablecer contraseña',
        'La contraseña de tu cuenta se cambió y cerramos tus otras sesiones abiertas.',
        '/auth/forgot-password',
    ],
    'account already exists' => [
        fn () => new AccountAlreadyExistsNotification,
        'Ya tienes una cuenta en Corex',
        'Iniciar sesión',
        'Alguien intentó crear una cuenta de Corex con tu correo, pero ya tienes una.',
        '/auth/login',
    ],
]);

it('renders dark backgrounds on the email structure used by mobile clients', function (): void {
    config(['mail.default' => 'array']);
    $user = User::factory()->make(['id' => 101, 'email' => 'alvaro@example.com']);

    $user->notifyNow(new VerifyEmailNotification);

    $html = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getHtmlBody();
    $document = new DOMDocument;
    $document->loadHTML($html);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//meta[@name="color-scheme" and @content="dark"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "wrapper") and @bgcolor="#090a0c"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "content") and @bgcolor="#090a0c"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "inner-body") and @bgcolor="#111318"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "inner-body")]/tr/td[@bgcolor="#111318"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "inner-body")]/tr/td[contains(@class, "header") and @bgcolor="#151820"]'))->toHaveCount(1)
        ->and($xpath->query('//table[contains(@class, "footer") and contains(@style, "background-color: #090a0c")]'))->toHaveCount(1);
});
