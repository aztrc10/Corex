<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\DB;

/**
 * Confirms an account's email from a signed link. Idempotent: an already confirmed account keeps its
 * original date and fires no event.
 */
final class VerifyEmail
{
    /**
     * @throws InvalidSignatureException when the account does not exist or the hash no longer matches its email.
     */
    public function handle(string $id, string $hash): void
    {
        // The row lock turns "is it verified?" and the write into one step, so concurrent clicks on
        // the same link record the date and fire Verified exactly once.
        $verifiedUser = DB::transaction(function () use ($id, $hash): ?User {
            $user = ctype_digit($id) ? User::whereKey($id)->lockForUpdate()->first() : null;

            // The signature proves the link was issued by us; the hash binds it to the current email.
            if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
                throw new InvalidSignatureException;
            }

            if ($user->hasVerifiedEmail()) {
                return null;
            }

            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        });

        if ($verifiedUser) {
            event(new Verified($verifiedUser));
        }
    }
}
