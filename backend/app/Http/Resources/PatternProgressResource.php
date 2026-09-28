<?php

namespace App\Http\Resources;

use App\Models\Pattern;
use App\Models\PatternState;
use App\Services\Fsrs\PatternStrength;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The user's progress on a pattern: its catalog detail, their memory state, the forgetting curve
 * and the stats of their attempts.
 *
 * @property-read Pattern $pattern
 * @property-read PatternState|null $state
 * @property-read array{desired_retention: float, points: list<array{at: string, retention: float}>}|null $curve
 * @property-read array{days: int, retention: float}|null $projection
 * @property-read array<string, mixed> $attempts
 */
class PatternProgressResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'pattern' => new PatternResource($this->resource['pattern']),
            'state' => $this->resource['state'] ? new PatternStateResource($this->resource['state']) : null,
            /** @var array{desired_retention: float, points: list<array{at: string, retention: float}>}|null */
            'curve' => $this->resource['curve'],
            /** @var array{days: int, retention: float}|null */
            'projection' => $this->resource['projection'],
            'strength_levels' => [
                'fragile_below' => PatternStrength::FRAGILE_THRESHOLD_DAYS,
                'solid_from' => PatternStrength::SOLID_THRESHOLD_DAYS,
            ],
            /** @var array{total: int, by_result: array{easy_solved: int, solved: int, hinted: int, failed: int}, first_at: string|null, last_at: string|null, last_failed_at: string|null, streak_without_failures: int} */
            'attempts' => $this->resource['attempts'],
        ];
    }
}
