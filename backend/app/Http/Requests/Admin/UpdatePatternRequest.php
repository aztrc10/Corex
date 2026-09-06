<?php

namespace App\Http\Requests\Admin;

use App\Models\Pattern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePatternRequest extends FormRequest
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
        $key = (string) $this->route('pattern');
        $ignoreColumn = is_numeric($key) ? 'id' : 'slug';

        return [
            'pattern_name' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique(Pattern::class, 'name')->ignore($key, $ignoreColumn),
            ],
            'tier' => ['sometimes', 'required', 'integer', 'between:1,3'],
            'description' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Reject a distinct new name that collides on the derived slug (ignoring this pattern).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('pattern_name') || ! $this->filled('pattern_name')) {
                return;
            }

            $key = (string) $this->route('pattern');
            $column = is_numeric($key) ? 'id' : 'slug';
            $slug = Str::slug((string) $this->input('pattern_name'));

            $exists = Pattern::where('slug', $slug)
                ->where($column, '!=', $key)
                ->exists();

            if ($exists) {
                $validator->errors()->add('pattern_name', 'Ya existe un patrón con un nombre equivalente.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'pattern_name.unique' => 'Ya existe un patrón con ese nombre.',
            'pattern_name.max' => 'El nombre no puede superar los 100 caracteres.',
            'tier.between' => 'El tier debe ser 1, 2 o 3.',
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
