<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when an auth request cannot be stored: the mail job could not be queued or the password
 * transaction failed. The exception handler turns this into a neutral 503 problem+json response,
 * and it stays out of ProblemException on purpose so the underlying outage reaches the logs.
 */
class RequestNotPersistedException extends RuntimeException {}
