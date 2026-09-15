<?php

namespace App\Http\Resources;

use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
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
            'id' => $this->id,
            'result' => $this->result,
            'review_duration' => $this->review_duration,
            'created_at' => $this->created_at,
            'problem' => $this->whenLoaded('problem', fn () => [
                'id' => $this->problem->id,
                'problem_name' => $this->problem->title,
                'slug' => $this->problem->slug,
                'url' => $this->problem->url,
                'difficulty' => $this->problem->difficulty,
            ]),
            'pattern' => $this->whenLoaded('pattern', fn () => [
                'id' => $this->pattern->id,
                'pattern_name' => $this->pattern->name,
                'slug' => $this->pattern->slug,
                'tier' => $this->pattern->tier,
            ]),
            'pattern_state' => $this->when(
                $this->relationLoaded('currentPatternState') && $this->currentPatternState,
                fn () => [
                    'state' => $this->currentPatternState->state,
                    'stability' => $this->currentPatternState->stability,
                    'difficulty' => $this->currentPatternState->difficulty,
                    'retrievability' => $this->currentPatternState->retrievability,
                    'retention' => Retrievability::at(
                        $this->currentPatternState->stability,
                        $this->currentPatternState->last_review,
                        now(),
                    ),
                    'strength' => PatternStrength::for(
                        $this->currentPatternState->state,
                        $this->currentPatternState->stability,
                    ),
                    'next_review_due' => $this->currentPatternState->next_review_due,
                    'last_review' => $this->currentPatternState->last_review,
                ],
            ),
        ];
    }
}
