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
            'tier' => ['nullable', 'integer', 'between:1,3'],
            'review' => ['nullable', 'string', 'in:overdue,week,unpracticed'],
            'order' => ['nullable', 'string', 'in:catalog,next_review'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pattern_name.max' => 'El nombre no puede superar los 100 caracteres.',
            'tier.integer' => 'El tier debe ser 1, 2 o 3.',
            'tier.between' => 'El tier debe ser 1, 2 o 3.',
            'review.in' => 'El filtro de repaso debe ser overdue, week o unpracticed.',
            'order.in' => 'El orden debe ser catalog o next_review.',
        ];
    }
}
