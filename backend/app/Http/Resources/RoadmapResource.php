<?php

namespace App\Http\Resources;

use App\Models\Pattern;
use App\Models\PatternState;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The catalog graph and the caller's current memory, without additional database queries.
 *
 * @property array{patterns: Collection<int, Pattern>, states: Collection<int, PatternState>, now: CarbonInterface} $resource
 */
class RoadmapResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{nodes: list<array<string, mixed>>, edges: list<array{pattern_id: int, prerequisite_pattern_id: int}>}
     */
    public function toArray(Request $request): array
    {
        $patterns = $this->resource['patterns'];
        $states = $this->resource['states'];
        $now = $this->resource['now'];

        /** @var list<array{id: int, name: string, slug: string, tier: int, track: 'interview'|'competitive'|'both', sort_order: int, description: string|null, problems_count: int, state: array{strength: 'building'|'fragile'|'growing'|'solid', retention: float|null, next_review_due: CarbonInterface|null, is_overdue: bool}|null}> $nodes */
        $nodes = $patterns->map(function (Pattern $pattern) use ($states, $now): array {
            $state = $states->get($pattern->id);

            return [
                'id' => $pattern->id,
                'name' => $pattern->name,
                'slug' => $pattern->slug,
                'tier' => $pattern->tier,
                'track' => $pattern->track,
                'sort_order' => $pattern->sort_order,
                'description' => $pattern->description,
                'problems_count' => $pattern->problems_count,
                'state' => $state === null ? null : $this->stateFor($state, $now),
            ];
        })->all();

        /** @var list<array{pattern_id: int, prerequisite_pattern_id: int}> $edges */
        $edges = $patterns->flatMap(
            fn (Pattern $pattern) => $pattern->prerequisites->map(fn (Pattern $prerequisite): array => [
                'pattern_id' => $pattern->id,
                'prerequisite_pattern_id' => $prerequisite->id,
            ])
        )->values()->all();

        return [
            /** @var list<array{id: int, name: string, slug: string, tier: int, track: 'interview'|'competitive'|'both', sort_order: int, description: string|null, problems_count: int, state: array{strength: 'building'|'fragile'|'growing'|'solid', retention: float|null, next_review_due: CarbonInterface|null, is_overdue: bool}|null}> */
            'nodes' => $nodes,
            /** @var list<array{pattern_id: int, prerequisite_pattern_id: int}> */
            'edges' => $edges,
        ];
    }

    /**
     * @return array{strength: 'building'|'fragile'|'growing'|'solid', retention: float|null, next_review_due: CarbonInterface|null, is_overdue: bool}
     */
    private function stateFor(PatternState $state, CarbonInterface $now): array
    {
        return [
            'strength' => $state->strength,
            'retention' => $state->retention,
            'next_review_due' => $state->next_review_due,
            'is_overdue' => $state->next_review_due !== null && $state->next_review_due->lt($now),
        ];
    }
}
