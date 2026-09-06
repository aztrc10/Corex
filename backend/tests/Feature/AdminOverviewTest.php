<?php

use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;

it('rejects unauthenticated access to the admin overview', function (): void {
    $this->getJson('/api/admin/overview')->assertStatus(401);
});

it('forbids regular users from the admin overview', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/admin/overview')->assertStatus(403);
});

it('returns catalog counts for an admin', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->count(2)->create();
    Pattern::factory()->count(3)->create();
    Problem::factory()->count(4)->create();

    $this->actingAs($admin)->getJson('/api/admin/overview')
        ->assertOk()
        ->assertJsonPath('data.active_users', 3) // 2 users + the admin
        ->assertJsonPath('data.actual_patterns', 3)
        ->assertJsonPath('data.actual_problems', 4);
});
