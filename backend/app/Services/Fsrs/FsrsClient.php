<?php

namespace App\Services\Fsrs;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Thin HTTP client for the Python FSRS microservice. It is the only place in
 * Laravel that talks to that service.
 */
class FsrsClient
{
    /**
     * Send a review to the microservice and return the pattern's new memory state.
     *
     * @throws FsrsServiceException when the service is unreachable or errors out.
     */
    public function review(FsrsReviewData $data): FsrsResultData
    {
        try {
            $response = Http::baseUrl((string) config('services.fsrs.url'))
                ->timeout((int) config('services.fsrs.timeout'))
                ->withHeaders(['X-FSRS-Secret' => (string) config('services.fsrs.secret')])
                ->post('/review', $data->toPayload())
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new FsrsServiceException('The FSRS service is unavailable.', previous: $exception);
        }

        return FsrsResultData::fromResponse($response->json());
    }
}
