<?php

namespace App\Rules;

use App\Services\Catalog\ProblemIdentity;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A link to a problem on one of the recognized judges. Anything else is refused rather than stored, since
 * Corex only ever shows links it rebuilt itself.
 */
class SupportedProblemLink implements ValidationRule
{
    private const MESSAGE = 'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.';

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ProblemIdentity::fromUrl($value) === null) {
            $fail(self::MESSAGE);
        }
    }
}
