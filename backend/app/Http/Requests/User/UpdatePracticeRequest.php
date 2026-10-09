<?php

namespace App\Http\Requests\User;

use App\Models\Pattern;
use App\Services\Catalog\ProblemPlatform;
use App\Services\Practice\PracticeProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePracticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The whole practice profile: it replaces the one saved before.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rated = array_map(fn (ProblemPlatform $platform): string => $platform->value, self::ratedPlatforms());

        return [
            'goal' => ['required', 'string', Rule::in(PracticeProfile::GOALS)],
            'level' => ['required', 'string', Rule::in(PracticeProfile::LEVELS)],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['string', 'distinct', Rule::in(self::judges())],
            'ratings' => ['sometimes', 'array:'.implode(',', $rated)],
            'ratings.*' => ['nullable', 'integer', 'between:0,4000'],
            'known_pattern_ids' => ['sometimes', 'array', 'max:100'],
            'known_pattern_ids.*' => ['integer', 'distinct', Rule::exists(Pattern::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'goal.required' => 'Elige para qué practicas.',
            'goal.in' => 'El objetivo debe ser interview, competitive o both.',
            'level.required' => 'Elige tu nivel.',
            'level.in' => 'El nivel debe ser beginner, intermediate o advanced.',
            'platforms.required' => 'Elige al menos un juez en el que practicas.',
            'platforms.array' => 'Los jueces deben enviarse como una lista.',
            'platforms.min' => 'Elige al menos un juez en el que practicas.',
            'platforms.*.distinct' => 'No repitas el mismo juez.',
            'platforms.*.in' => 'El juez debe ser leetcode, codeforces, atcoder o cses.',
            'ratings.array' => 'Los ratings solo pueden ser de Codeforces o AtCoder.',
            'ratings.*.integer' => 'El rating debe ser un número entre 0 y 4000.',
            'ratings.*.between' => 'El rating debe ser un número entre 0 y 4000.',
            'known_pattern_ids.array' => 'Los patrones deben enviarse como una lista.',
            'known_pattern_ids.max' => 'Puedes marcar como mucho 100 patrones.',
            'known_pattern_ids.*.integer' => 'Cada patrón debe identificarse por su ID.',
            'known_pattern_ids.*.distinct' => 'No repitas el mismo patrón.',
            'known_pattern_ids.*.exists' => 'Uno de los patrones marcados no existe.',
        ];
    }

    /**
     * The profile as it is stored: ratings left empty are dropped and ids are integers.
     *
     * @return array{goal: string, level: string, platforms: list<string>, ratings: array<string, int>, known_pattern_ids: list<int>}
     */
    public function practice(): array
    {
        $data = $this->validated();

        return [
            'goal' => $data['goal'],
            'level' => $data['level'],
            'platforms' => array_values($data['platforms']),
            'ratings' => array_map('intval', array_filter($data['ratings'] ?? [], fn (mixed $rating): bool => $rating !== null)),
            'known_pattern_ids' => array_map('intval', array_values($data['known_pattern_ids'] ?? [])),
        ];
    }

    /**
     * The recognized judges; a catalog problem on any other site cannot be preferred.
     *
     * @return list<string>
     */
    private static function judges(): array
    {
        return array_values(array_map(
            fn (ProblemPlatform $platform): string => $platform->value,
            array_filter(ProblemPlatform::cases(), fn (ProblemPlatform $platform): bool => $platform !== ProblemPlatform::Other),
        ));
    }

    /**
     * @return list<ProblemPlatform>
     */
    private static function ratedPlatforms(): array
    {
        return array_values(array_filter(ProblemPlatform::cases(), fn (ProblemPlatform $platform): bool => $platform->hasRatingScale()));
    }
}
