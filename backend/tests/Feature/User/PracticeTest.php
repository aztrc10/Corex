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
    $known = Pattern::factory()->count(2)->create();
    $payload = practicePayload(['known_pattern_ids' => $known->pluck('id')->all()]);

    $this->actingAs($this->user)->putJson('/api/user/practice', $payload)
        ->assertOk()
        ->assertJsonPath('message', 'Perfil de práctica guardado.')
        ->assertJsonPath('data.practice', $payload);

    expect($this->user->fresh()->practice)->toBe($payload);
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
    'unknown goal' => [['goal' => 'olympiad'], 'goal', 'El objetivo debe ser interview, competitive o both.'],
    'unknown level' => [['level' => 'expert'], 'level', 'El nivel debe ser beginner, intermediate o advanced.'],
    'no judge' => [['platforms' => []], 'platforms', 'Elige al menos un juez en el que practicas.'],
    'a site that is not a judge' => [['platforms' => ['other']], 'platforms.0', 'El juez debe ser leetcode, codeforces, atcoder o cses.'],
    'the same judge twice' => [['platforms' => ['cses', 'cses']], 'platforms.0', 'No repitas el mismo juez.'],
    'a rating on a judge without one' => [['ratings' => ['leetcode' => 1900]], 'ratings', 'Los ratings solo pueden ser de Codeforces o AtCoder.'],
    'a rating out of range' => [['ratings' => ['codeforces' => 5000]], 'ratings.codeforces', 'El rating debe ser un número entre 0 y 4000.'],
    'a pattern that does not exist' => [['known_pattern_ids' => [999999]], 'known_pattern_ids.0', 'Uno de los patrones marcados no existe.'],
]);

it('caps the patterns declared known at 100 with 422', function (): void {
    $this->actingAs($this->user)->putJson('/api/user/practice', practicePayload(['known_pattern_ids' => range(1, 101)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['known_pattern_ids' => 'Puedes marcar como mucho 100 patrones.']);
});
