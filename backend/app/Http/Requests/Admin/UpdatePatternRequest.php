<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\MapsPatternAttributes;
use App\Models\Pattern;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePatternRequest extends FormRequest
{
    use MapsPatternAttributes;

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
            'pattern_name' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique(Pattern::class, 'name')->ignore($this->route('pattern')),
            ],
            'tier' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'track' => ['sometimes', 'required', 'string', Rule::in(Pattern::TRACKS)],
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

            $slug = Str::slug((string) $this->input('pattern_name'));

            $exists = Pattern::where('slug', $slug)
                ->whereKeyNot($this->route('pattern')->getKey())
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
            'tier.between' => 'El tier debe ser un número del 1 al 5.',
            'track.required' => 'El track no puede quedar vacío.',
            'track.in' => 'El track debe ser interview, competitive o both.',
        ];
    }
}
