<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Problem;
use App\Services\Catalog\ProblemIdentity;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * What the problem requests share (store, partial update and candidate approval): mapping the validated payload
 * to model columns, and the catalog checks that keep a link and a title from entering the catalog twice.
 */
trait HandlesProblemPayload
{
    /**
     * The validated fields present in the request, keyed by column: `problem_name` is stored as `title`. The
     * model derives the judge identity from `url` on save. Pattern links are not columns and stay out.
     *
     * @return array<string, mixed>
     */
    public function modelAttributes(): array
    {
        $data = $this->validated();

        if (array_key_exists('problem_name', $data)) {
            $data['title'] = $data['problem_name'];
        }

        return Arr::only($data, ['title', 'url', 'description', 'difficulty', 'rating']);
    }

    /**
     * A judge problem enters the catalog once: a link to one that another catalog problem already points to
     * is refused here, with the same identity the model will derive from it.
     */
    protected function rejectDuplicateLink(Validator $validator, ?Problem $ignore = null): void
    {
        $url = $this->input('url');
        $identity = is_string($url) && ! $validator->errors()->has('url') ? ProblemIdentity::fromUrl($url) : null;

        if ($identity === null) {
            return;
        }

        $taken = Problem::query()
            ->withIdentity($identity)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($taken) {
            $validator->errors()->add('url', 'Ese problema ya está en el catálogo.');
        }
    }

    /**
     * The slug is derived from the title and is unique, so a title whose slug another catalog problem already
     * has is refused.
     */
    protected function rejectDuplicateTitle(Validator $validator, ?Problem $ignore = null): void
    {
        if ($validator->errors()->has('problem_name') || ! $this->filled('problem_name')) {
            return;
        }

        $taken = Problem::query()
            ->where('slug', Str::slug((string) $this->input('problem_name')))
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($taken) {
            $validator->errors()->add('problem_name', 'Ya existe un problema con ese título.');
        }
    }
}
