<?php

namespace App\Services\Auth;

use App\Exceptions\AccountInactiveException;
use App\Exceptions\EmailNotVerifiedException;
use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Checks credentials and issues a Sanctum token, keeping one live token per device.
 *
 * The account row is locked while the password is checked and the token issued, so a login serializes
 * with a concurrent password reset or change on the same account.
 */
final class AuthenticateUser
{
    /**
     * @throws InvalidCredentialsException when the email is unknown or the password is wrong.
     * @throws AccountInactiveException when the account was deactivated.
     * @throws EmailNotVerifiedException when the email was never confirmed.
     */
    public function handle(string $email, string $password, string $deviceName, bool $remember, ?string $ip): IssuedToken
    {
        $lifetimeMinutes = $this->lifetimeMinutes($remember);
        $expiresAt = $lifetimeMinutes ? now()->addMinutes($lifetimeMinutes) : null;

        [$user, $token] = DB::transaction(function () use ($email, $password, $deviceName, $expiresAt, $ip): array {
            $user = User::where('email', $email)->lockForUpdate()->first();

            if (! $user || ! Hash::check($password, $user->password)) {
                Log::warning('auth.login_failed', [
                    'email' => $email,
                    'ip' => $ip,
                ]);

                throw new InvalidCredentialsException;
            }

            if (! $user->isActive()) {
                Log::warning('auth.login_inactive', [
                    'user_id' => $user->id,
                    'ip' => $ip,
                ]);

                throw new AccountInactiveException;
            }

            if (! $user->hasVerifiedEmail()) {
                throw new EmailNotVerifiedException;
            }

            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            $user->tokens()->where('name', $deviceName)->delete();

            return [$user, $user->createToken($deviceName, ['*'], $expiresAt)->plainTextToken];
        });

        Log::info('auth.login_success', [
            'user_id' => $user->id,
            'device_name' => $deviceName,
            'remember' => $remember,
            'ip' => $ip,
        ]);

        return new IssuedToken($user, $token, $expiresAt, $lifetimeMinutes);
    }

    /**
     * Short by default; extended only when the client asked to be remembered.
     */
    private function lifetimeMinutes(bool $remember): int
    {
        return $remember
            ? (int) config('sanctum.token_expiration_remember', 10080)
            : (int) config('sanctum.token_expiration_default', 480);
    }
}
