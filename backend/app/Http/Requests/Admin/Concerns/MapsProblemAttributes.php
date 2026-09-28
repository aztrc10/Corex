<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Support\Arr;

/**
 * Maps a validated problem payload to model columns, once for both store and partial update.
 */
trait MapsProblemAttributes
{
    /**
     * The validated fields present in the request, keyed by column: `problem_name` is stored as `title`.
     * Pattern links are not columns and stay out.
     *
     * @return array<string, mixed>
     */
    public function modelAttributes(): array
    {
        $data = $this->validated();

        if (array_key_exists('problem_name', $data)) {
            $data['title'] = $data['problem_name'];
        }

        return Arr::only($data, ['title', 'url', 'description', 'difficulty']);
    }
}
