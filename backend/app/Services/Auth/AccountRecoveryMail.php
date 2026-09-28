<?php

namespace App\Services\Auth;

use App\Exceptions\RequestNotPersistedException;
use App\Jobs\Auth\SendPasswordResetLink;
use App\Jobs\Auth\SendVerificationLink;
use Illuminate\Support\Facades\Bus;
use Throwable;

/**
 * Queues the account-recovery emails. The jobs are dispatched before any account lookup, so the
 * response never depends on whether the email is registered.
 */
final class AccountRecoveryMail
{
    /**
     * @throws RequestNotPersistedException when the queue cannot store the job.
     */
    public function sendVerificationLink(string $email): void
    {
        $this->queueOrFail(new SendVerificationLink($email));
    }

    /**
     * @throws RequestNotPersistedException when the queue cannot store the job.
     */
    public function sendPasswordResetLink(string $email): void
    {
        $this->queueOrFail(new SendPasswordResetLink($email));
    }

    /**
     * Pushes the job right away (not on PendingDispatch's destructor), so a queue that cannot store it
     * surfaces here as a neutral 503 instead of an error that would reveal anything about the request.
     *
     * @throws RequestNotPersistedException
     */
    private function queueOrFail(object $job): void
    {
        try {
            Bus::dispatch($job);
        } catch (Throwable $exception) {
            throw new RequestNotPersistedException(previous: $exception);
        }
    }
}
