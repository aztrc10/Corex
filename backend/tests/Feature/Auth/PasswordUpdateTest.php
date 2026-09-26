<?php

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('changes the password, keeps the current session and signs out the others', function (): void {
    Notification::fake();
    $user = User::factory()->create(['password' => 'current-pass']);
    $current = $user->createToken('laptop');
    $other = $user->createToken('phone');

    $this->withToken($current->plainTextToken)->putJson('/api/auth/password', [
        'current_password' => 'current-pass',
        'password' => 'brand-new-pass',
        'password_confirmation' => 'brand-new-pass',
    ])->assertOk()->assertJsonPath('message', 'Tu contraseña se actualizó. Cerramos tus otras sesiones.');

    expect(Hash::check('brand-new-pass', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->pluck('id')->all())->toBe([$current->accessToken->id])
        ->and($other->accessToken->fresh())->toBeNull();
    Notification::assertSentTo($user, PasswordChangedNotification::class);
});

it('rejects a wrong current password or a new password equal to it', function (array $payload, string $field): void {
    $user = User::factory()->create(['password' => 'current-pass']);
    $token = $user->createToken('laptop')->plainTextToken;

    $this->withToken($token)->putJson('/api/auth/password', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors([$field]);

    expect(Hash::check('current-pass', $user->fresh()->password))->toBeTrue();
})->with([
    'wrong current password' => [
        ['current_password' => 'nope-nope', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'],
        'current_password',
    ],
    'same as current' => [
        ['current_password' => 'current-pass', 'password' => 'current-pass', 'password_confirmation' => 'current-pass'],
        'password',
    ],
]);

it('requires authentication to change the password', function (): void {
    $this->putJson('/api/auth/password', [])->assertStatus(401);
});
