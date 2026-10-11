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
        // Known patterns are chosen once, on the first-run setup: a saved profile can keep them but never add any.
        $declared = PracticeProfile::of($this->user())?->knownPatternIds;
        $today = now()->timezone((string) config('app.display_timezone'));

        return [
            'goal' => ['required', 'string', Rule::in(PracticeProfile::GOALS)],
            'level' => ['required', 'string', Rule::in(PracticeProfile::LEVELS)],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['string', 'distinct', Rule::in(self::judges())],
            'ratings' => ['sometimes', 'array:'.implode(',', $rated)],
            'ratings.*' => ['nullable', 'integer', 'between:0,4000'],
            'known_pattern_ids' => ['sometimes', 'array', 'max:100'],
            'known_pattern_ids.*' => [
                'integer',
                'distinct',
                Rule::exists(Pattern::class, 'id'),
                ...($declared === null ? [] : [Rule::in($declared)]),
            ],
            // Each extra belongs to one goal: under any other goal it is dropped, never stored.
            'target_tier' => ['exclude_unless:goal,competitive', 'nullable', 'integer', 'between:2,5'],
            'interview_date' => [
                'exclude_unless:goal,interview',
                'nullable',
                'date_format:Y-m-d',
                'after:'.$today->toDateString(),
                'before_or_equal:'.$today->copy()->addYear()->toDateString(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'goal.required' => 'Elige para qué practicas.',
            'goal.in' => 'El objetivo debe ser interview, competitive o general.',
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
            'known_pattern_ids.*.in' => 'Los patrones que dominas solo se eligen al configurar tu práctica; ya no puedes agregar más.',
            'target_tier.integer' => 'La meta debe ser un tier del 2 al 5.',
            'target_tier.between' => 'La meta debe ser un tier del 2 al 5.',
            'interview_date.date_format' => 'La fecha de la entrevista debe tener el formato AAAA-MM-DD.',
            'interview_date.after' => 'La fecha de la entrevista debe ser posterior a hoy.',
            'interview_date.before_or_equal' => 'La fecha de la entrevista no puede estar a más de un año.',
        ];
    }

    /**
     * The profile as it is stored: ratings left empty are dropped, ids are integers, and the target tier and the
     * interview date are kept only when there is one.
     *
     * @return array{goal: string, level: string, platforms: list<string>, ratings: array<string, int>, known_pattern_ids: list<int>, target_tier?: int, interview_date?: string}
     */
    public function practice(): array
    {
        $data = $this->validated();

        return array_filter([
            'goal' => $data['goal'],
            'level' => $data['level'],
            'platforms' => array_values($data['platforms']),
            'ratings' => array_map('intval', array_filter($data['ratings'] ?? [], fn (mixed $rating): bool => $rating !== null)),
            'known_pattern_ids' => array_map('intval', array_values($data['known_pattern_ids'] ?? [])),
            'target_tier' => isset($data['target_tier']) ? (int) $data['target_tier'] : null,
            'interview_date' => $data['interview_date'] ?? null,
        ], fn (mixed $value): bool => $value !== null);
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
