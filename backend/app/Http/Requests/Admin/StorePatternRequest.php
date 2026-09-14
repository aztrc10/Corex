<?php

namespace App\Http\Requests\Admin;

use App\Models\Pattern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePatternRequest extends FormRequest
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
            'pattern_name' => ['required', 'string', 'min:8', 'max:100', Rule::unique(Pattern::class, 'name')],
            'tier' => ['required', 'integer', 'between:1,3'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Reject a distinct name that collides on the derived slug (server-side field).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('pattern_name') || ! $this->filled('pattern_name')) {
                return;
            }

            $slug = Str::slug((string) $this->input('pattern_name'));

            if (Pattern::where('slug', $slug)->exists()) {
                $validator->errors()->add('pattern_name', 'Ya existe un patrón con un nombre equivalente.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'pattern_name.required' => 'El nombre del patrón es obligatorio.',
            'pattern_name.unique' => 'Ya existe un patrón con ese nombre.',
            'pattern_name.max' => 'El nombre no puede superar los 100 caracteres.',
            'pattern_name.min' => 'El nombre es de minimo de 8 caracteres',
            'tier.required' => 'El tier es obligatorio.',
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
