<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The user's guided review run: today in the display timezone, how far ahead the queue looks,
 * and the steps themselves.
 *
 * @property-read string $today
 * @property-read int $horizon_hours
 * @property-read list<array{state: mixed, suggested_problem: mixed}> $items
 */
class ReviewQueueResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'today' => $this->resource['today'],
            /** @var int */
            'horizon_hours' => $this->resource['horizon_hours'],
            'items' => ReviewQueueItemResource::collection($this->resource['items']),
        ];
    }
}
