<?php

namespace App\Http\Requests\Admin;

use App\Models\Pattern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StorePrerequisiteRequest extends FormRequest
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
     * Guard the prerequisite graph: no self-reference, no duplicate edge, and no cycle.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $patternId = $this->resolvePatternId((string) $this->route('pattern'));

            if ($patternId === null) {
                return; // The controller answers 404 for a missing pattern.
            }

            $prerequisiteId = (int) $this->input('prerequisite_pattern_id');

            if ($prerequisiteId === $patternId) {
                $validator->errors()->add('prerequisite_pattern_id', 'Un patrón no puede ser su propio prerequisito.');

                return;
            }

            $alreadyLinked = DB::table('pattern_prerequisites')
                ->where('pattern_id', $patternId)
                ->where('prerequisite_pattern_id', $prerequisiteId)
                ->exists();

            if ($alreadyLinked) {
                $validator->errors()->add('prerequisite_pattern_id', 'Ese prerequisito ya está asignado.');

                return;
            }

            if ($this->createsCycle($patternId, $prerequisiteId)) {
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
     * Resolve the route pattern by its numeric id or its slug.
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
