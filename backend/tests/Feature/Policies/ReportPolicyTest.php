<?php

use App\Models\Report;
use App\Models\User;

dataset('report abilities', ['viewAnyReport', 'viewReport', 'createReport']);

test('an active user holds every report ability', function (string $ability): void {
    $user = User::factory()->make();

    expect($user->can($ability, Report::class))->toBeTrue();
})->with('report abilities');

test('an admin holds no report ability', function (string $ability): void {
    $admin = User::factory()->admin()->make();

    expect($admin->can($ability, Report::class))->toBeFalse();
})->with('report abilities');

test('an inactive user holds no report ability', function (string $ability): void {
    $user = User::factory()->make(['is_active' => false]);

    expect($user->can($ability, Report::class))->toBeFalse();
})->with('report abilities');
