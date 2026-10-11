<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'tier' => ['nullable', 'integer', 'between:1,5'],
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
            'tier.between' => 'El tier debe ser un número del 1 al 5.',
            'per_page.integer' => 'El tamaño de página debe ser un número entre 1 y 100.',
            'per_page.between' => 'El tamaño de página debe ser un número entre 1 y 100.',
        ];
    }
}
