<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserPatternRequest extends FormRequest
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
            'track' => ['nullable', 'string', 'in:interview,competitive'],
            'max_tier' => ['nullable', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'in:overdue,week,unpracticed'],
            'order' => ['nullable', 'string', 'in:catalog,next_review'],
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
            'tier.integer' => 'El tier debe ser un número del 1 al 5.',
            'tier.between' => 'El tier debe ser un número del 1 al 5.',
            'track.in' => 'El track debe ser interview o competitive.',
            'max_tier.integer' => 'El tier máximo debe ser un número del 1 al 5.',
            'max_tier.between' => 'El tier máximo debe ser un número del 1 al 5.',
            'review.in' => 'El filtro de repaso debe ser overdue, week o unpracticed.',
            'order.in' => 'El orden debe ser catalog o next_review.',
            'per_page.integer' => 'El tamaño de página debe ser un número entre 1 y 100.',
            'per_page.between' => 'El tamaño de página debe ser un número entre 1 y 100.',
        ];
    }
}
