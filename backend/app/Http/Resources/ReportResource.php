<?php

namespace App\Http\Resources;

use App\Services\Catalog\ProblemIdentity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** @var int */
            'id' => $this->id,
            'result' => $this->result,
            'review_duration' => $this->review_duration,
            'created_at' => $this->created_at,
            // Every report names its problem the same way, wherever it came from: `source` says whether it is
            // a catalog problem, a judge problem outside the catalog, or only a title the user typed. An outside
            // link is always the one Corex rebuilt from the judge id, never what the user pasted.
            'problem' => $this->when($this->relationLoaded('problem'), fn () => [
                'id' => $this->problem === null ? null : $this->problem->id,
                'problem_name' => $this->problem?->title ?? $this->problem_title ?? $this->externalIdentity()?->label() ?? '',
                'slug' => $this->problem?->slug,
                'url' => $this->problem ? $this->problem->url : $this->externalIdentity()?->url(),
                /** @var 'easy'|'medium'|'hard'|null */
                'difficulty' => $this->problem?->difficulty,
                /** @var 'leetcode'|'codeforces'|'atcoder'|'cses'|'other'|null */
                'platform' => ($this->problem ? $this->problem->platform : $this->externalIdentity()?->platform)?->value,
                'source' => $this->problem ? 'catalog' : ($this->external_problem_id ? 'external' : 'custom'),
            ]),
            'pattern' => $this->whenLoaded('pattern', fn () => [
                /** @var int */
                'id' => $this->pattern->id,
                'pattern_name' => $this->pattern->name,
                'slug' => $this->pattern->slug,
                /** @var int */
                'tier' => $this->pattern->tier,
            ]),
            'pattern_state' => $this->when(
                $this->relationLoaded('currentPatternState') && $this->currentPatternState,
                fn () => [
                    'state' => $this->currentPatternState->state,
                    /** @var float */
                    'stability' => $this->currentPatternState->stability,
                    /** @var float */
                    'difficulty' => $this->currentPatternState->difficulty,
                    /** @var float */
                    'retrievability' => $this->currentPatternState->retrievability,
                    'retention' => $this->currentPatternState->retention,
                    'strength' => $this->currentPatternState->strength,
                    'next_review_due' => $this->currentPatternState->next_review_due,
                    'last_review' => $this->currentPatternState->last_review,
                ],
            ),
        ];
    }

    private function externalIdentity(): ?ProblemIdentity
    {
        return $this->external_problem_id === null ? null : $this->externalProblem?->identity();
    }
}
