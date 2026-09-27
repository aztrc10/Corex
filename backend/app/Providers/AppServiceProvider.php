<?php

namespace App\Providers;

use App\Http\Documentation\ProblemDocumentation;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

            return [
                Limit::perMinute(5)->by('auth-login-account:'.$email),
                Limit::perMinute(20)->by('auth-login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return [
                Limit::perMinute(3)->by('auth-register-minute:'.$request->ip()),
                Limit::perHour(20)->by('auth-register-hour:'.$request->ip()),
            ];
        });

        // Requests that send an email (verification resend, forgot password): per IP and per mailbox.
        RateLimiter::for('auth-mail', function (Request $request) {
            $email = $this->emailKey($request);

            return [
                Limit::perMinute(3)->by('auth-mail-ip:'.$request->ip()),
                Limit::perHour(5)->by('auth-mail-email:'.$email),
            ];
        });

        // Redeeming a reset link has its own budget, so asking for links cannot lock the reset out.
        RateLimiter::for('auth-reset', function (Request $request) {
            $email = $this->emailKey($request);

            return [
                Limit::perMinute(3)->by('auth-reset-ip:'.$request->ip()),
                Limit::perHour(5)->by('auth-reset-email:'.$email),
            ];
        });

        RateLimiter::for('auth-password', function (Request $request) {
            return Limit::perMinute(5)->by('auth-password:'.((string) optional($request->user())->id ?: $request->ip()));
        });

        Password::defaults(fn () => Password::min(8)->max(255));

        Scramble::configure()->withDocumentTransformers(ProblemDocumentation::class);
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
}
