<?php

namespace App\Services\Auth;

use App\Exceptions\RequestNotPersistedException;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Consumes a password-reset token: sets the new password, signs out every session, and confirms the
 * email (the link proved the owner reads that mailbox). Events fire only after the commit.
 */
final class ResetPassword
{
    /**
     * @param  array{email: string, password: string, password_confirmation: string, token: string}  $credentials
     *
     * @throws ValidationException when the token is invalid or expired, or the email is unknown.
     * @throws RequestNotPersistedException when the reset could not be stored; nothing changed.
     */
    public function handle(array $credentials): void
    {
        try {
            [$status, $resetUser, $verifiedNow] = DB::transaction(function () use ($credentials): array {
                // Locking the account row first serializes this with login, password change and any
                // other reset, so the broker checks and consumes the token exactly once.
                User::where('email', $credentials['email'])->lockForUpdate()->first();

                $resetUser = null;
                $verifiedNow = false;

                $status = Password::reset($credentials, function (User $user, string $password) use (&$resetUser, &$verifiedNow): void {
                    $verifiedNow = ! $user->hasVerifiedEmail();

                    $user->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                        'email_verified_at' => $user->email_verified_at ?? now(),
                    ])->save();

                    $user->tokens()->delete();
                    $resetUser = $user;
                });

                return [$status, $resetUser, $verifiedNow];
            });
        } catch (QueryException $exception) {
            throw new RequestNotPersistedException(previous: $exception);
        }

        // An unknown email and a bad token get the same answer, so the endpoint cannot enumerate accounts.
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => ['El enlace no es válido o ya expiró.']]);
        }

        if ($verifiedNow) {
            event(new Verified($resetUser));
        }

        event(new PasswordReset($resetUser));
    }
}
