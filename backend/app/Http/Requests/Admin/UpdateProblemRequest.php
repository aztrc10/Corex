<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\HandlesProblemPayload;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProblemRequest extends FormRequest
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
            'problem_name' => ['sometimes', 'required', 'string', 'max:150'],
            'url' => ['sometimes', 'nullable', 'url:http,https', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'difficulty' => ['sometimes', 'nullable', 'in:easy,medium,hard'],
            'rating' => ['sometimes', 'nullable', 'integer', 'between:0,4000'],
        ];
    }

    /**
     * Reject a link whose judge problem, or a new title whose derived slug, already belongs to another
     * catalog problem.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->rejectDuplicateLink($validator, $this->route('problem'));
            $this->rejectDuplicateTitle($validator, $this->route('problem'));
        });
    }

    public function messages(): array
    {
        return [
            'problem_name.max' => 'El título no puede superar los 150 caracteres.',
            'url.url' => 'La URL no es válida.',
            'difficulty.in' => 'La dificultad debe ser easy, medium o hard.',
            'rating.integer' => 'El rating debe ser un número entre 0 y 4000.',
            'rating.between' => 'El rating debe ser un número entre 0 y 4000.',
        ];
    }
}
