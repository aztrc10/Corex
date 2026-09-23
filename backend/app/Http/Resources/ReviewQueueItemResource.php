<?php

namespace App\Http\Resources;

use App\Models\PatternState;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One step of the guided review: the pattern that falls due, how well the user still recalls it,
 * and the problem suggested to practise it on.
 */
class ReviewQueueItemResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $now = now();
        /** @var PatternState $state */
        $state = $this->resource['state'];
        $problem = $this->resource['suggested_problem'];

        return [
            'pattern' => [
                'id' => $state->pattern->id,
                'pattern_name' => $state->pattern->name,
                'slug' => $state->pattern->slug,
                'tier' => $state->pattern->tier,
            ],
            'state' => [
                'state' => $state->state,
                'stability' => $state->stability,
                'difficulty' => $state->difficulty,
                'retention' => Retrievability::at($state->stability, $state->last_review, $now),
                'strength' => PatternStrength::for($state->state, $state->stability),
                'last_review' => $state->last_review,
                'next_review_due' => $state->next_review_due,
            ],
            'due_date' => $state->next_review_due->copy()->timezone(config('app.display_timezone'))->toDateString(),
            'is_overdue' => $state->next_review_due->lt($now),
            'suggested_problem' => $problem === null ? null : [
                'id' => $problem->id,
                'problem_name' => $problem->title,
                'slug' => $problem->slug,
                'url' => $problem->url,
                'difficulty' => $problem->difficulty,
                // The pattern of this step, shaped like the catalogue so the report form can
                // consume the suggestion without a second request.
                'patterns' => [[
                    'id' => $state->pattern->id,
                    'pattern_name' => $state->pattern->name,
                    'slug' => $state->pattern->slug,
                    'tier' => $state->pattern->tier,
                ]],
                'last_attempted_at' => $problem->last_attempt,
            ],
        ];
    }
}
