<?php

namespace App\Http\Requests\Admin;

use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProblemRequest extends FormRequest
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
            'problem_name' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'pattern_ids' => ['required', 'array', 'min:1'],
            'pattern_ids.*' => ['integer', 'distinct', Rule::exists('patterns', 'id')],
        ];
    }

    /**
     * Reject a title whose derived slug already exists (server-side field).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('problem_name') || ! $this->filled('problem_name')) {
                return;
            }

            $slug = Str::slug((string) $this->input('problem_name'));

            if (Problem::where('slug', $slug)->exists()) {
                $validator->errors()->add('problem_name', 'Ya existe un problema con ese título.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'problem_name.required' => 'El título del problema es obligatorio.',
            'problem_name.max' => 'El título no puede superar los 150 caracteres.',
            'url.url' => 'La URL no es válida.',
            'difficulty.in' => 'La dificultad debe ser easy, medium o hard.',
            'pattern_ids.required' => 'Debes vincular el problema al menos a un patrón.',
            'pattern_ids.array' => 'Los patrones deben enviarse como una lista.',
            'pattern_ids.min' => 'Debes vincular el problema al menos a un patrón.',
            'pattern_ids.*.integer' => 'Cada patrón debe identificarse por su ID.',
            'pattern_ids.*.distinct' => 'No repitas el mismo patrón.',
            'pattern_ids.*.exists' => 'Uno de los patrones seleccionados no existe.',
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
}
