<?php

namespace App\Http\Requests\User;

use App\Services\Catalog\ProblemPlatform;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Filters for the problem catalog index.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'problem_name' => ['nullable', 'string', 'max:150'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'pattern' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', Rule::enum(ProblemPlatform::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'problem_name.max' => 'El título no puede superar los 150 caracteres.',
            'difficulty.in' => 'La dificultad debe ser easy, medium o hard.',
            'pattern.max' => 'El patrón no puede superar los 120 caracteres.',
            'platform.enum' => 'La plataforma debe ser leetcode, codeforces, atcoder, cses u other.',
        ];
    }
}
