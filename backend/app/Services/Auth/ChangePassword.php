<?php

namespace App\Services\Auth;

use App\Exceptions\RequestNotPersistedException;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Changes the password of a signed-in account, keeps only the current session, voids any pending
 * reset link and queues the "password changed" notice inside the same transaction.
 */
final class ChangePassword
{
    /**
     * @throws AuthenticationException when a concurrent reset already revoked the current session.
     * @throws ValidationException when the current password is wrong.
     * @throws RequestNotPersistedException when the change could not be stored; nothing changed.
     */
    public function handle(User $user, int|string $currentTokenId, string $currentPassword, string $newPassword): void
    {
        try {
            DB::transaction(function () use ($user, $currentTokenId, $currentPassword, $newPassword): void {
                $locked = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

                // A reset may have landed between validation and the lock: this session must have
                // survived it, and the current password is checked again against the locked row.
                if (! $locked->tokens()->whereKey($currentTokenId)->exists()) {
                    throw new AuthenticationException;
                }

                if (! Hash::check($currentPassword, $locked->password)) {
                    throw ValidationException::withMessages(['current_password' => ['La contraseña actual no es correcta.']]);
                }

                $locked->forceFill([
                    'password' => $newPassword,
                    'remember_token' => Str::random(60),
                ])->save();

                $locked->tokens()->whereKeyNot($currentTokenId)->delete();
                Password::broker()->getRepository()->delete($locked);

                $locked->notify(new PasswordChangedNotification);
            });
        } catch (QueryException $exception) {
            throw new RequestNotPersistedException(previous: $exception);
        }
    }
}
