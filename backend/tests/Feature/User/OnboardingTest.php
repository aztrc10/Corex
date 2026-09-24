<?php

use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('rejects unauthenticated access', function (): void {
    $this->postJson('/api/user/onboarding/complete')->assertStatus(401);
});

it('starts a new account with the tour pending', function (): void {
    expect($this->user->has_completed_onboarding)->toBeFalse();
});

it('marks the tour as seen and answers with the refreshed user', function (): void {
    $this->actingAs($this->user)->postJson('/api/user/onboarding/complete')
        ->assertOk()
        ->assertJsonPath('data.has_completed_onboarding', true);

    expect($this->user->fresh()->has_completed_onboarding)->toBeTrue();
});

// The SPA fires this without awaiting and may retry, so a second call must be a no-op, not a 4xx.
it('is idempotent', function (): void {
    $this->actingAs($this->user)->postJson('/api/user/onboarding/complete')->assertOk();
    $this->actingAs($this->user)->postJson('/api/user/onboarding/complete')
        ->assertOk()
        ->assertJsonPath('data.has_completed_onboarding', true);
});

it('refuses an admin, whose zone has no tour', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->postJson('/api/user/onboarding/complete')->assertStatus(403);
});

// How the SPA learns the state on boot: no extra request, it rides on the user resource.
it('reports the flag through /auth/me', function (): void {
    $this->actingAs($this->user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.has_completed_onboarding', false);

    $this->actingAs($this->user)->postJson('/api/user/onboarding/complete')->assertOk();

    $this->actingAs($this->user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.has_completed_onboarding', true);
});
