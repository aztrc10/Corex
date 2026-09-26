<?php

namespace App\Providers;

use App\Exceptions\Problem;
use App\Http\Documentation\ProblemDocumentation;
use App\Models\User;
use Dedoc\Scramble\Scramble;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api-public', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('api-private', function (Request $request) {
            return Limit::perMinute(60)->by((string) optional($request->user())->id ?: $request->ip());
        });

        // The account budget must not depend on the caller's IP, or rotating addresses resets it.
        RateLimiter::for('auth-login', function (Request $request) {
            $email = $this->emailKey($request);
            $tooMany = fn (Request $request, array $headers) => $this->tooManyAttempts('Demasiados intentos de inicio de sesión. Intenta de nuevo más tarde.', $headers);

            return [
                Limit::perMinute(5)->by('auth-login-account:'.$email)->response($tooMany),
                Limit::perMinute(20)->by('auth-login-ip:'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('auth-register', function (Request $request) {
            $tooMany = fn (Request $request, array $headers) => $this->tooManyAttempts('Demasiados intentos de registro. Intenta de nuevo más tarde.', $headers);

            return [
                Limit::perMinute(3)->by('auth-register-minute:'.$request->ip())->response($tooMany),
                Limit::perHour(20)->by('auth-register-hour:'.$request->ip())->response($tooMany),
            ];
        });

        // Requests that send an email (verification resend, forgot password): per IP and per mailbox.
        RateLimiter::for('auth-mail', function (Request $request) {
            $email = $this->emailKey($request);
            $tooMany = fn (Request $request, array $headers) => $this->tooManyAttempts('Demasiadas solicitudes de correo. Intenta de nuevo más tarde.', $headers);

            return [
                Limit::perMinute(3)->by('auth-mail-ip:'.$request->ip())->response($tooMany),
                Limit::perHour(5)->by('auth-mail-email:'.$email)->response($tooMany),
            ];
        });

        // Redeeming a reset link has its own budget, so asking for links cannot lock the reset out.
        RateLimiter::for('auth-reset', function (Request $request) {
            $email = $this->emailKey($request);
            $tooMany = fn (Request $request, array $headers) => $this->tooManyAttempts('Demasiados intentos de restablecer la contraseña. Intenta de nuevo más tarde.', $headers);

            return [
                Limit::perMinute(3)->by('auth-reset-ip:'.$request->ip())->response($tooMany),
                Limit::perHour(5)->by('auth-reset-email:'.$email)->response($tooMany),
            ];
        });

        RateLimiter::for('auth-password', function (Request $request) {
            $tooMany = fn (Request $request, array $headers) => $this->tooManyAttempts('Demasiados intentos de cambiar la contraseña. Intenta de nuevo en un minuto.', $headers);

            return Limit::perMinute(5)->by('auth-password:'.((string) optional($request->user())->id ?: $request->ip()))->response($tooMany);
        });

        Password::defaults(fn () => Password::min(8)->max(255));

        $this->configureAuthEmails();

        Scramble::configure()->withDocumentTransformers(ProblemDocumentation::class);
    }

    /**
     * Emailed links point at the SPA, which calls the API with their parameters. The verification
     * signature is relative so it holds whether the API is reached through the Vite proxy or a
     * production domain.
     */
    private function configureAuthEmails(): void
    {
        VerifyEmail::createUrlUsing(function (User $user): string {
            $signed = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes((int) config('auth.verification.expire', 60)),
                ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
                absolute: false,
            );
            parse_str((string) parse_url($signed, PHP_URL_QUERY), $query);

            return rtrim((string) config('app.frontend_url'), '/').'/auth/verify-email?'.http_build_query([
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
                'expires' => $query['expires'] ?? null,
                'signature' => $query['signature'] ?? null,
            ]);
        });

        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => (new MailMessage)
            ->subject('Confirma tu correo en Corex')
            ->greeting('¡Hola, '.$user->name.'!')
            ->line('Confirma tu correo para activar tu cuenta de Corex.')
            ->action('Confirmar correo', $url)
            ->line('El enlace vence en '.config('auth.verification.expire', 60).' minutos. Si no creaste esta cuenta, ignora este correo.'));

        $resetUrl = fn (User $user, string $token): string => rtrim((string) config('app.frontend_url'), '/')
            .'/auth/reset-password?'.http_build_query(['token' => $token, 'email' => $user->getEmailForPasswordReset()]);

        ResetPassword::createUrlUsing($resetUrl);

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject('Restablece tu contraseña de Corex')
            ->greeting('¡Hola, '.$user->name.'!')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->action('Restablecer contraseña', $resetUrl($user, $token))
            ->line('El enlace vence en '.config('auth.passwords.users.expire', 60).' minutos. Si no lo pediste, ignora este correo.'));
    }

    /**
     * Limiters run before the FormRequest, so a non-string `email` (an array or object) must not be
     * cast to text here: it simply shares the empty key and is rejected by validation afterwards.
     */
    private function emailKey(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? mb_strtolower(trim($email)) : '';
    }

    /**
     * @param  array<string, string|int>  $headers  Rate-limit headers from the limiter, including Retry-After.
     */
    private function tooManyAttempts(string $detail, array $headers): JsonResponse
    {
        return Problem::response(
            'rate-limit-exceeded',
            'Demasiadas solicitudes',
            Response::HTTP_TOO_MANY_REQUESTS,
            $detail,
            ['retry_after' => (int) ($headers['Retry-After'] ?? 60)],
            $headers,
        );
    }
}
