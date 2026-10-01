<?php

namespace App\Http\Requests\User;

use App\Rules\SupportedProblemLink;
use App\Services\Catalog\ProblemIdentity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

class ProblemLookupRequest extends FormRequest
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
            'url' => ['required', 'string', 'max:2048', new SupportedProblemLink],
        ];
    }

    /**
     * The judge problem the validated link points to.
     */
    public function identity(): ProblemIdentity
    {
        return ProblemIdentity::fromUrl((string) $this->validated('url'))
            ?? throw new LogicException('The link was validated as a supported problem link.');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required' => 'Pega el link del problema.',
            'url.string' => 'El link debe ser texto.',
            'url.max' => 'El link es demasiado largo.',
        ];
    }
}
