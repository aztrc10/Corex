<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatternResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pattern_name' => $this->name,
            'slug' => $this->slug,
            'tier' => $this->tier,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
            'problems_per_pattern' => $this->whenCounted('problems'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
