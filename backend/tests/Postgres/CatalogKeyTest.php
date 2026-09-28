<?php

use App\Models\Pattern;
use App\Models\User;

it('answers 404 for a numeric key that is not a canonical bigint id', function (string $key): void {
    $admin = User::factory()->admin()->create();
    Pattern::factory()->create();

    $this->actingAs($admin)->getJson('/api/admin/patterns/'.rawurlencode($key))
        ->assertNotFound()
        ->assertJsonPath('detail', 'El patrón solicitado no existe.');
})->with([
    'decimal' => '1.5',
    'exponent' => '1e2',
    'beyond bigint' => '99999999999999999999',
]);

it('filters problems by a non-canonical numeric pattern key without a database error', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/problems?pattern=1e2')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
