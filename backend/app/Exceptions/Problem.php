<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

/**
 * Builds every error the API returns, as an RFC 9457 problem detail.
 *
 * This is the only place that knows the envelope's shape, so the status reaches the body and the
 * HTTP response from a single argument and the two can never disagree (RFC 9457, section 3.1.2).
 */
final class Problem
{
    /**
     * Namespace every problem type of this API lives under.
     */
    public const NAMESPACE = 'https://corex.app/problems/';

    public const MEDIA_TYPE = 'application/problem+json';

    /**
     * @param  string  $type  Problem type, relative to the namespace (e.g. "not-found").
     * @param  string  $title  Summary of the type; it belongs to the type, not to the occurrence.
     * @param  string  $detail  Explanation of this occurrence, to help the client correct it.
     * @param  array<string, mixed>  $extensions  Type-specific members, e.g. "errors" or "retry_after".
     * @param  array<string, string>  $headers  Extra response headers, e.g. "Retry-After".
     */
    public static function response(
        string $type,
        string $title,
        int $status,
        string $detail,
        array $extensions = [],
        array $headers = [],
    ): JsonResponse {
        return response()->json([
            'type' => self::NAMESPACE.$type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            ...$extensions,
        ], $status, [...$headers, 'Content-Type' => self::MEDIA_TYPE]);
    }
}
