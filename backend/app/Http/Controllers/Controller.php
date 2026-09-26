<?php

namespace App\Http\Controllers;

use App\Exceptions\RequestNotPersistedException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Bus;
use Throwable;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Pushes a job right away (not on PendingDispatch's destructor), so a queue that cannot store it
     * surfaces here as a neutral 503 instead of an error that would reveal anything about the request.
     */
    protected function queueOrFail(object $job): void
    {
        try {
            Bus::dispatch($job);
        } catch (Throwable $exception) {
            throw new RequestNotPersistedException(previous: $exception);
        }
    }
}
