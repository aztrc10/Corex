<?php

namespace App\Services\Fsrs;

use RuntimeException;

/**
 * Raised when the FSRS microservice is unreachable or answers with an error.
 * The exception handler turns this into a 503 problem+json response.
 */
class FsrsServiceException extends RuntimeException {}
