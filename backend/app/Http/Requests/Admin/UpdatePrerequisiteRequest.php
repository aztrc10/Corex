<?php

namespace App\Http\Requests\Admin;

use App\Rules\PrerequisiteEdge;
use App\Services\Catalog\PrerequisiteGraph;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrerequisiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(PrerequisiteGraph $graph): array
    {
        return [
            'prerequisite_pattern_id' => [
                'bail', 'required', 'integer', Rule::exists('patterns', 'id'),
                new PrerequisiteEdge($this->route('pattern'), $graph, $this->route('prerequisite')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'prerequisite_pattern_id.required' => 'El prerequisito es obligatorio.',
            'prerequisite_pattern_id.exists' => 'El patrón prerequisito no existe.',
        ];
    }
}
