<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\MapsProblemAttributes;
use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateProblemRequest extends FormRequest
{
    use MapsProblemAttributes;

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
        ];
    }

    /**
     * Reject a new title whose derived slug already exists (ignoring this problem).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('problem_name') || ! $this->filled('problem_name')) {
                return;
            }

            $slug = Str::slug((string) $this->input('problem_name'));

            $exists = Problem::where('slug', $slug)
                ->whereKeyNot($this->route('problem')->getKey())
                ->exists();

            if ($exists) {
                $validator->errors()->add('problem_name', 'Ya existe un problema con ese título.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'problem_name.max' => 'El título no puede superar los 150 caracteres.',
            'url.url' => 'La URL no es válida.',
            'difficulty.in' => 'La dificultad debe ser easy, medium o hard.',
        ];
    }
}
