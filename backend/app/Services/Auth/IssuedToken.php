<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * A personal access token just issued at login, with the lifetime it was given.
 */
final readonly class IssuedToken
{
    public function __construct(
        public User $user,
        public string $plainTextToken,
        public ?Carbon $expiresAt,
        public int $expiresInMinutes,
    ) {}
}
