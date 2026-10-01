<?php

namespace App\Rules;

use App\Models\Pattern;
use App\Services\Catalog\PrerequisiteGraph;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The prerequisite graph rules for a new edge from $pattern: no self-reference, no duplicate, no cycle.
 *
 * When an existing edge is re-pointed, $replacing is the prerequisite it currently points to, and pointing
 * it to that same pattern again is a no-op. PrerequisiteGraph::writeWithoutCycle re-checks the cycle rule
 * under its lock; this rule gives the friendly field error in the common case.
 */
class PrerequisiteEdge implements ValidationRule
{
    /**
     * $pattern is always the bound route model while validating; it is only null when the rules are read
     * outside a request (the API documentation generator).
     */
    public function __construct(
        private ?Pattern $pattern,
        private PrerequisiteGraph $graph,
        private ?Pattern $replacing = null,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $prerequisiteId = (int) $value;

        if ($this->pattern === null || $prerequisiteId === $this->replacing?->id) {
            return;
        }

        if ($prerequisiteId === $this->pattern->id) {
            $fail('Un patrón no puede ser su propio prerequisito.');

            return;
        }

        if ($this->pattern->prerequisites()->whereKey($prerequisiteId)->exists()) {
            $fail('Ese prerequisito ya está asignado.');

            return;
        }

        if ($this->graph->createsCycle($this->pattern->id, $prerequisiteId)) {
            $fail(PrerequisiteGraph::CYCLE_MESSAGE);
        }
    }
}
