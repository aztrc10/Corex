<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminPatternRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Filters for the patterns index.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pattern_name' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'integer', 'between:1,3'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pattern_name.max' => 'El nombre no puede superar los 100 caracteres.',
            'tier.between' => 'El tier debe ser 1, 2 o 3.',
            'per_page.integer' => 'El tamaño de página debe ser un número entero.',
            'per_page.between' => 'El tamaño de página debe estar entre 1 y 100.',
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
