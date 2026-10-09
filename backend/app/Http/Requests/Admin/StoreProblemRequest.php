<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\HandlesProblemPayload;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProblemRequest extends FormRequest
{
    use HandlesProblemPayload;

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
            'problem_name' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'rating' => ['nullable', 'integer', 'between:0,4000'],
            'pattern_ids' => ['required', 'array', 'min:1'],
            'pattern_ids.*' => ['integer', 'distinct', Rule::exists('patterns', 'id')],
        ];
    }

    /**
     * Reject a link whose judge problem, or a title whose derived slug, is already in the catalog.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->rejectDuplicateLink($validator);
            $this->rejectDuplicateTitle($validator);
        });
    }

    public function messages(): array
    {
        return [
            'problem_name.required' => 'El título del problema es obligatorio.',
            'problem_name.max' => 'El título no puede superar los 150 caracteres.',
            'url.url' => 'La URL no es válida.',
            'difficulty.in' => 'La dificultad debe ser easy, medium o hard.',
            'rating.integer' => 'El rating debe ser un número entre 0 y 4000.',
            'rating.between' => 'El rating debe ser un número entre 0 y 4000.',
            'pattern_ids.required' => 'Debes vincular el problema al menos a un patrón.',
            'pattern_ids.array' => 'Los patrones deben enviarse como una lista.',
            'pattern_ids.min' => 'Debes vincular el problema al menos a un patrón.',
            'pattern_ids.*.integer' => 'Cada patrón debe identificarse por su ID.',
            'pattern_ids.*.distinct' => 'No repitas el mismo patrón.',
            'pattern_ids.*.exists' => 'Uno de los patrones seleccionados no existe.',
        ];
    }
}
