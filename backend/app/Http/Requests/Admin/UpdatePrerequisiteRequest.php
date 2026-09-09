<?php

namespace App\Http\Requests\Admin;

use App\Models\Pattern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdatePrerequisiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'prerequisite_pattern_id' => ['required', 'integer', Rule::exists('patterns', 'id')],
        ];
    }

    /**
     * Re-pointing an edge must obey the same graph rules as adding one. The current target
     * (the {prerequisite} being replaced) is ignored, so pointing to it again is a no-op.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $patternId = $this->resolvePatternId((string) $this->route('pattern'));
            $currentId = $this->resolvePatternId((string) $this->route('prerequisite'));

            if ($patternId === null || $currentId === null) {
                return; // The controller answers 404 for a missing pattern or edge.
            }

            $newId = (int) $this->input('prerequisite_pattern_id');

            if ($newId === $currentId) {
                return; // Pointing to the same pattern is a no-op.
            }

            if ($newId === $patternId) {
                $validator->errors()->add('prerequisite_pattern_id', 'Un patrón no puede ser su propio prerequisito.');

                return;
            }

            $alreadyLinked = DB::table('pattern_prerequisites')
                ->where('pattern_id', $patternId)
                ->where('prerequisite_pattern_id', $newId)
                ->exists();

            if ($alreadyLinked) {
                $validator->errors()->add('prerequisite_pattern_id', 'Ese prerequisito ya está asignado.');

                return;
            }

            if ($this->createsCycle($patternId, $newId)) {
                $validator->errors()->add('prerequisite_pattern_id', 'Eso crearía un ciclo de prerequisitos.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'prerequisite_pattern_id.required' => 'El prerequisito es obligatorio.',
            'prerequisite_pattern_id.exists' => 'El patrón prerequisito no existe.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => $validator->errors(),
        ], 422, ['Content-Type' => 'application/problem+json']));
    }

    /**
     * Resolve a pattern by its numeric id or its slug.
     */
    private function resolvePatternId(string $key): ?int
    {
        return is_numeric($key)
            ? Pattern::where('id', $key)->value('id')
            : Pattern::where('slug', $key)->value('id');
    }

    /**
     * Adding "pattern requires prerequisite" closes a cycle if the prerequisite already
     * (transitively) requires the pattern. Walk the prerequisite chain from the prerequisite.
     */
    private function createsCycle(int $patternId, int $prerequisiteId): bool
    {
        $visited = [];
        $stack = [$prerequisiteId];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $patternId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            $parents = DB::table('pattern_prerequisites')
                ->where('pattern_id', $current)
                ->pluck('prerequisite_pattern_id')
                ->all();

            foreach ($parents as $parent) {
                $stack[] = (int) $parent;
            }
        }

        return false;
    }
}
