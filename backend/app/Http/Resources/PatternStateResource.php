<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatternStateResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pattern_id' => $this->pattern_id,
            'state' => $this->state,
            'stability' => $this->stability,
            'difficulty' => $this->difficulty,
            'step' => $this->step,
            'last_review' => $this->last_review,
            'next_review_due' => $this->next_review_due,
            'retrievability' => $this->retrievability,
            'retention' => $this->retention,
            'strength' => $this->strength,
            'pattern' => PatternResource::make($this->whenLoaded('pattern')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
