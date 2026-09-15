<?php

namespace App\Http\Requests\Report;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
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
            'problem_id' => ['required', 'integer', Rule::exists('problems', 'id')],
            'pattern_id' => ['required', 'integer', Rule::exists('patterns', 'id')],
            'result' => ['required', 'in:failed,hinted,solved,easy_solved'],
            'review_duration' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * A problem may belong to several patterns, so the (problem, pattern) pair must
     * actually be linked. This runs only once the individual fields are valid.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $linked = DB::table('pattern_problem')
                ->where('problem_id', $this->integer('problem_id'))
                ->where('pattern_id', $this->integer('pattern_id'))
                ->exists();

            if (! $linked) {
                $validator->errors()->add('problem_id', 'El problema no pertenece a ese patrón.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'problem_id.required' => 'El problema es obligatorio.',
            'problem_id.integer' => 'El problema debe ser un identificador numérico.',
            'problem_id.exists' => 'El problema seleccionado no existe.',
            'pattern_id.required' => 'El patrón es obligatorio.',
            'pattern_id.integer' => 'El patrón debe ser un identificador numérico.',
            'pattern_id.exists' => 'El patrón seleccionado no existe.',
            'result.required' => 'El resultado es obligatorio.',
            'result.in' => 'El resultado debe ser failed, hinted, solved o easy_solved.',
            'review_duration.integer' => 'La duración debe ser un número entero de milisegundos.',
            'review_duration.min' => 'La duración no puede ser negativa.',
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
