<?php

namespace App\Providers;

use App\Http\Documentation\ApiSchemaCorrections;
use App\Http\Documentation\MiddlewareProblemResponses;
use App\Http\Documentation\ProblemDocumentation;
use App\Http\Documentation\QueryParameterAttributes;
use App\Models\Report;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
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
        // A report is reachable only by its owner; anyone else gets the same 404 as a missing one.
        Route::bind('report', function (string $value): Report {
            return Report::query()->where('user_id', Auth::id())->findOrFail($value);
        });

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
        RateLimiter::for('auth-mail', fn (Request $request) => $this->recoveryLimits($request, 'auth-mail'));

        // Redeeming a reset link has its own budget, so asking for links cannot lock the reset out.
        RateLimiter::for('auth-reset', fn (Request $request) => $this->recoveryLimits($request, 'auth-reset'));

        RateLimiter::for('auth-password', function (Request $request) {
            return Limit::perMinute(5)->by('auth-password:'.((string) optional($request->user())->id ?: $request->ip()));
        });

        Password::defaults(fn () => Password::min(8)->max(255));

        Scramble::configure()
            ->withOperationTransformers(MiddlewareProblemResponses::class)
            ->withOperationTransformers(QueryParameterAttributes::class)
            ->withOperationTransformers(ApiSchemaCorrections::class)
            ->withDocumentTransformers(ProblemDocumentation::class);
    }

    /**
     * The account-recovery budget: per IP and per mailbox. Each limiter passes its own prefix, so the
     * two budgets stay separate while their limits cannot drift apart.
     *
     * @return list<Limit>
     */
    private function recoveryLimits(Request $request, string $prefix): array
    {
        return [
            Limit::perMinute(3)->by($prefix.'-ip:'.$request->ip()),
            Limit::perHour(5)->by($prefix.'-email:'.$this->emailKey($request)),
        ];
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
