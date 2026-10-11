<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Support\Arr;

/**
 * Maps a validated pattern payload to model columns, once for both store and partial update.
 */
trait MapsPatternAttributes
{
    /**
     * The validated fields present in the request, keyed by column: `pattern_name` is stored as `name`,
     * and a null `sort_order` means "no explicit order" (0).
     *
     * @return array<string, mixed>
     */
    public function modelAttributes(): array
    {
        $data = $this->validated();

        if (array_key_exists('pattern_name', $data)) {
            $data['name'] = $data['pattern_name'];
        }

        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] ??= 0;
        }

        return Arr::only($data, ['name', 'tier', 'track', 'description', 'sort_order']);
    }
}
