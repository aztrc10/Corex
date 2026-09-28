<?php

namespace App\Http\Resources;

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
            'problem' => $this->whenLoaded('problem', fn () => [
                /** @var int */
                'id' => $this->problem->id,
                'problem_name' => $this->problem->title,
                'slug' => $this->problem->slug,
                'url' => $this->problem->url,
                'difficulty' => $this->problem->difficulty,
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
}
