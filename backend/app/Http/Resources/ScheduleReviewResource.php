<?php

namespace App\Http\Resources;

use App\Models\PatternState;
use App\Services\Fsrs\Retrievability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One scheduled review: the pattern, when it falls due and how well the user still recalls it.
 *
 * @mixin PatternState
 */
class ScheduleReviewResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $now = now();

        return [
            'pattern' => [
                'id' => $this->pattern->id,
                'pattern_name' => $this->pattern->name,
                'slug' => $this->pattern->slug,
                'tier' => $this->pattern->tier,
            ],
            'state' => $this->state,
            'next_review_due' => $this->next_review_due,
            'due_date' => $this->next_review_due->copy()->timezone(config('app.display_timezone'))->toDateString(),
            'retention' => Retrievability::at($this->stability, $this->last_review, $now),
            'is_overdue' => $this->next_review_due->lt($now),
        ];
    }
}
