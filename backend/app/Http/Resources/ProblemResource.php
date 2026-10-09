<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProblemResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'problem_name' => $this->title,
            'slug' => $this->slug,
            'url' => $this->url,
            /** @var 'leetcode'|'codeforces'|'atcoder'|'cses'|'other'|null */
            'platform' => $this->platform?->value,
            'description' => $this->description,
            'difficulty' => $this->difficulty,
            'rating' => $this->rating,
            'patterns' => PatternResource::collection($this->whenLoaded('patterns')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
