<?php

namespace App\Http\Requests\Report;

use App\Models\Problem;
use App\Rules\SupportedProblemLink;
use App\Services\Catalog\ProblemIdentity;
use App\Services\Review\ReportedProblem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    /**
     * The catalog problem the submitted link points to, once looked up (false: looked up, none).
     */
    private Problem|false|null $linkedCatalogProblem = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The problem comes either from the catalog (`problem_id`) or from outside it: a judge link, a title, or
     * both. FSRS only needs the pattern.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'problem_id' => [
                'nullable', 'integer', Rule::exists('problems', 'id'),
                'required_without_all:problem_url,problem_title', 'prohibits:problem_url,problem_title',
            ],
            'problem_url' => ['nullable', 'string', 'max:2048', new SupportedProblemLink],
            'problem_title' => ['nullable', 'string', 'max:150'],
            'problem_rating' => ['nullable', 'integer', 'between:0,4000'],
            'pattern_id' => ['required', 'integer', Rule::exists('patterns', 'id')],
            'result' => ['required', 'in:failed,hinted,solved,easy_solved'],
            'review_duration' => ['nullable', 'integer', 'min:0', 'max:59999000'],
        ];
    }

    /**
     * A catalog problem may belong to several patterns, so the (problem, pattern) pair must actually be
     * linked, also when the problem was named by a link that turned out to be in the catalog. This runs only
     * once the individual fields are valid.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('problem_id') && ! $this->isLinked($this->integer('problem_id'))) {
                $validator->errors()->add('problem_id', 'El problema no pertenece a ese patrón.');
            }

            $catalogProblem = $this->linkedCatalogProblem();

            if ($catalogProblem !== null && ! $this->isLinked($catalogProblem->id)) {
                $validator->errors()->add('problem_url', 'Ese problema ya está en el catálogo y no pertenece a ese patrón.');
            }

            if ($this->filled('problem_rating') && $this->identity()?->platform->hasRatingScale() !== true) {
                $validator->errors()->add('problem_rating', 'Solo los problemas de Codeforces o AtCoder llevan rating.');
            }
        });
    }

    /**
     * The validated problem reference. A link to a judge problem that is already in the catalog counts as
     * that catalog problem, which keeps its own rating: the one the user gave is only for problems outside.
     */
    public function reportedProblem(): ReportedProblem
    {
        if ($this->filled('problem_id')) {
            return ReportedProblem::catalog($this->integer('problem_id'));
        }

        $title = $this->validated('problem_title');
        $identity = $this->identity();

        if ($identity === null) {
            return ReportedProblem::custom((string) $title);
        }

        $catalogProblem = $this->linkedCatalogProblem();

        $rating = $this->validated('problem_rating');

        return $catalogProblem === null
            ? ReportedProblem::external($identity, $title, $rating === null ? null : (int) $rating)
            : ReportedProblem::catalog($catalogProblem->id);
    }

    /**
     * @return array{pattern_id: int|string, result: string, review_duration?: int|string|null}
     */
    public function attempt(): array
    {
        return $this->safe()->only(['pattern_id', 'result', 'review_duration']);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'problem_id.required_without_all' => 'Indica el problema: elígelo del catálogo, pega su link o escribe su nombre.',
            'problem_id.prohibits' => 'Elige un problema del catálogo o indica uno de fuera, no ambos.',
            'problem_id.integer' => 'El problema debe ser un identificador numérico.',
            'problem_id.exists' => 'El problema seleccionado no existe.',
            'problem_url.string' => 'El link debe ser texto.',
            'problem_url.max' => 'El link es demasiado largo.',
            'problem_title.string' => 'El nombre del problema debe ser texto.',
            'problem_title.max' => 'El nombre del problema no puede superar los 150 caracteres.',
            'problem_rating.integer' => 'El rating debe ser un número entre 0 y 4000.',
            'problem_rating.between' => 'El rating debe ser un número entre 0 y 4000.',
            'pattern_id.required' => 'El patrón es obligatorio.',
            'pattern_id.integer' => 'El patrón debe ser un identificador numérico.',
            'pattern_id.exists' => 'El patrón seleccionado no existe.',
            'result.required' => 'El resultado es obligatorio.',
            'result.in' => 'El resultado debe ser failed, hinted, solved o easy_solved.',
            'review_duration.integer' => 'La duración debe ser un número entero de milisegundos.',
            'review_duration.min' => 'La duración no puede ser negativa.',
            'review_duration.max' => 'La duración no puede superar 999 minutos y 59 segundos.',
        ];
    }

    private function isLinked(int $problemId): bool
    {
        return DB::table('pattern_problem')
            ->where('problem_id', $problemId)
            ->where('pattern_id', $this->integer('pattern_id'))
            ->exists();
    }

    private function identity(): ?ProblemIdentity
    {
        return $this->filled('problem_url') ? ProblemIdentity::fromUrl((string) $this->input('problem_url')) : null;
    }

    private function linkedCatalogProblem(): ?Problem
    {
        if ($this->linkedCatalogProblem === null) {
            $identity = $this->identity();
            $this->linkedCatalogProblem = ($identity === null ? null : Problem::query()->withIdentity($identity)->first()) ?? false;
        }

        return $this->linkedCatalogProblem ?: null;
    }
}
