<?php

use App\Models\Pattern;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

/**
 * A complete, valid practice profile, with the given fields replaced.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function practicePayload(array $overrides = []): array
{
    return array_merge([
        'goal' => 'competitive',
        'level' => 'advanced',
        'platforms' => ['codeforces', 'cses'],
        'ratings' => ['codeforces' => 1700],
        'known_pattern_ids' => [],
    ], $overrides);
}

it('rejects unauthenticated access to the practice profile', function (): void {
    $this->putJson('/api/user/practice', practicePayload())->assertUnauthorized();
});

it('refuses an admin, whose zone has no practice profile', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->putJson('/api/user/practice', practicePayload())->assertForbidden();

    expect($admin->fresh()->practice)->toBeNull();
});

it('starts a new account without a practice profile', function (): void {
    $this->actingAs($this->user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.practice', null);
});

it('saves the practice profile and answers with the refreshed user', function (): void {
    $this->freezeTime();
    $known = Pattern::factory()->count(2)->create();
    $payload = practicePayload(['known_pattern_ids' => $known->pluck('id')->all()]);
    // A save means the user saw their ratings: it restarts the count behind the rating reminder.
    $stored = [...$payload, 'ratings_checked_at' => now()->toIso8601String()];

    $this->actingAs($this->user)->putJson('/api/user/practice', $payload)
        ->assertOk()
        ->assertJsonPath('message', 'Perfil de práctica guardado.')
        ->assertJsonPath('data.practice', $stored);

    expect($this->user->fresh()->practice)->toBe($stored);
});

it('replaces the whole profile, so a pattern left out is no longer declared known', function (): void {
    $pattern = Pattern::factory()->create();
    $this->user->forceFill(['practice' => practicePayload(['known_pattern_ids' => [$pattern->id]])])->save();

    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['goal' => 'interview', 'level' => 'beginner', 'platforms' => ['leetcode'], 'ratings' => []]))
        ->assertOk()
        ->assertJsonPath('data.practice.known_pattern_ids', []);

    expect($this->user->fresh()->practice)->toMatchArray(['goal' => 'interview', 'level' => 'beginner', 'known_pattern_ids' => []]);
});

it('drops a rating left empty instead of storing it', function (): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['ratings' => ['codeforces' => 1700, 'atcoder' => null]]))
        ->assertOk();

    expect($this->user->fresh()->practice['ratings'])->toBe(['codeforces' => 1700]);
});

it('requires the goal, the level and at least one judge with 422', function (): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'goal' => 'Elige para qué practicas.',
            'level' => 'Elige tu nivel.',
            'platforms' => 'Elige al menos un juez en el que practicas.',
        ]);

    expect($this->user->fresh()->practice)->toBeNull();
});

it('rejects an invalid practice profile with 422', function (array $overrides, string $field, string $message): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);

    expect($this->user->fresh()->practice)->toBeNull();
})->with([
    'the removed goal both' => [['goal' => 'both'], 'goal', 'El objetivo debe ser interview, competitive o general.'],
    'unknown goal' => [['goal' => 'olympiad'], 'goal', 'El objetivo debe ser interview, competitive o general.'],
    'unknown level' => [['level' => 'expert'], 'level', 'El nivel debe ser beginner, intermediate o advanced.'],
    'no judge' => [['platforms' => []], 'platforms', 'Elige al menos un juez en el que practicas.'],
    'a site that is not a judge' => [['platforms' => ['other']], 'platforms.0', 'El juez debe ser leetcode, codeforces, atcoder o cses.'],
    'the same judge twice' => [['platforms' => ['cses', 'cses']], 'platforms.0', 'No repitas el mismo juez.'],
    'a rating on a judge without one' => [['ratings' => ['leetcode' => 1900]], 'ratings', 'Los ratings solo pueden ser de Codeforces o AtCoder.'],
    'a rating out of range' => [['ratings' => ['codeforces' => 5000]], 'ratings.codeforces', 'El rating debe ser un número entre 0 y 4000.'],
    'a target below tier 2' => [['target_tier' => 1], 'target_tier', 'La meta debe ser un tier del 2 al 5.'],
    'a target above tier 5' => [['target_tier' => 6], 'target_tier', 'La meta debe ser un tier del 2 al 5.'],
    'a pattern that does not exist' => [['known_pattern_ids' => [999999]], 'known_pattern_ids.0', 'Uno de los patrones marcados no existe.'],
]);

it('keeps the target tier of a competitive goal and drops it under any other goal', function (): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['target_tier' => 3]))
        ->assertOk()
        ->assertJsonPath('data.practice.target_tier', 3);

    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['goal' => 'interview', 'platforms' => ['leetcode'], 'target_tier' => 3]))
        ->assertOk()
        ->assertJsonMissingPath('data.practice.target_tier');

    expect($this->user->fresh()->practice)->not->toHaveKey('target_tier');
});

it('refuses to add known patterns once the profile is saved, but keeps the ones chosen at setup', function (): void {
    [$chosen, $later] = Pattern::factory()->count(2)->create();
    $this->user->forceFill(['practice' => practicePayload(['known_pattern_ids' => [$chosen->id]])])->save();

    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['level' => 'intermediate', 'known_pattern_ids' => [$chosen->id]]))
        ->assertOk()
        ->assertJsonPath('data.practice.known_pattern_ids', [$chosen->id]);

    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['known_pattern_ids' => [$chosen->id, $later->id]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['known_pattern_ids.1' => 'Los patrones que dominas solo se eligen al configurar tu práctica; ya no puedes agregar más.']);

    expect($this->user->fresh()->practice['known_pattern_ids'])->toBe([$chosen->id]);
});

it('caps the patterns declared known at 100 with 422', function (): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['known_pattern_ids' => range(1, 101)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['known_pattern_ids' => 'Puedes marcar como mucho 100 patrones.']);
});
