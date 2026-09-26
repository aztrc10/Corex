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
        $url = (string) config('services.fsrs.url');
        $secret = (string) config('services.fsrs.secret');

        $this->ensureSecretCanTravel($url, $secret);

        try {
            $response = Http::baseUrl($url)
                ->timeout((int) config('services.fsrs.timeout'))
                ->withHeaders(['X-FSRS-Secret' => $secret])
                ->post('/review', $data->toPayload())
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new FsrsServiceException('The FSRS service is unavailable.', previous: $exception);
        }

        return FsrsResultData::fromResponse($response->json());
    }

    /**
     * Refuse to send the shared secret unless it exists and travels over TLS or stays on loopback.
     *
     * @throws FsrsServiceException
     */
    private function ensureSecretCanTravel(string $url, string $secret): void
    {
        if ($secret === '') {
            throw new FsrsServiceException('The FSRS shared secret is not configured.');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = trim(strtolower((string) parse_url($url, PHP_URL_HOST)), '[]');

        if ($scheme !== 'https' && ! in_array($host, ['127.0.0.1', '::1', 'localhost'], true)) {
            throw new FsrsServiceException('The FSRS service URL must use https outside loopback.');
        }
    }
}
