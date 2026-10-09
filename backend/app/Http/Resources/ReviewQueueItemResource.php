<?php

namespace App\Http\Resources;

use App\Models\PatternState;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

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
                /** @var int */
                'id' => $state->pattern->id,
                'pattern_name' => $state->pattern->name,
                'slug' => $state->pattern->slug,
                /** @var int */
                'tier' => $state->pattern->tier,
            ],
            'state' => [
                'state' => $state->state,
                /** @var float */
                'stability' => $state->stability,
                /** @var float */
                'difficulty' => $state->difficulty,
                /** @var float|null */
                'retention' => $state->retention,
                /** @var 'building'|'fragile'|'growing'|'solid' */
                'strength' => $state->strength,
                'last_review' => $state->last_review,
                'next_review_due' => $state->next_review_due,
            ],
            'due_date' => $state->next_review_due->copy()->timezone(config('app.display_timezone'))->toDateString(),
            /** @var bool */
            'is_overdue' => $state->next_review_due->lt($now),
            'suggested_problem' => $problem === null ? null : [
                /** @var int */
                'id' => $problem->id,
                'problem_name' => $problem->title,
                'slug' => $problem->slug,
                'url' => $problem->url,
                /** @var 'leetcode'|'codeforces'|'atcoder'|'cses'|'other'|null */
                'platform' => $problem->platform,
                'difficulty' => $problem->difficulty,
                'rating' => $problem->rating === null ? null : (int) $problem->rating,
                // The pattern of this step, shaped like the catalogue so the report form can
                // consume the suggestion without a second request.
                'patterns' => [[
                    /** @var int */
                    'id' => $state->pattern->id,
                    'pattern_name' => $state->pattern->name,
                    'slug' => $state->pattern->slug,
                    /** @var int */
                    'tier' => $state->pattern->tier,
                ]],
                'last_attempted_at' => $problem->last_attempt === null ? null : Carbon::parse($problem->last_attempt)->toJSON(),
            ],
        ];
    }
}
