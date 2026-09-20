<?php

namespace App\Http\Resources;

use App\Models\PatternState;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The user's review calendar: today in the display timezone plus their scheduled reviews.
 *
 * @property-read string $today
 * @property-read Collection<int, PatternState> $reviews
 */
class ScheduleResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'today' => $this->resource['today'],
            'reviews' => ScheduleReviewResource::collection($this->resource['reviews']),
        ];
    }
}
