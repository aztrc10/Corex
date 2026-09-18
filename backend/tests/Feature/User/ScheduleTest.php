<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('rejects unauthenticated access to the schedule', function (): void {
    $this->getJson('/api/user/schedule')->assertStatus(401);
});

it('returns the scheduled reviews ordered by due date with retention and overdue flag', function (): void {
    $overduePattern = Pattern::factory()->create();
    $upcomingPattern = Pattern::factory()->create();

    // Created upcoming-first on purpose: the response must be sorted by next_review_due asc.
    PatternState::factory()->reviewed()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $upcomingPattern->id,
        'next_review_due' => now()->addDays(3),
    ]);
    PatternState::factory()->reviewed()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $overduePattern->id,
        'next_review_due' => now()->subDay(),
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/user/schedule')
        ->assertOk()
        ->assertJsonPath('data.reviews.0.pattern.id', $overduePattern->id)
        ->assertJsonPath('data.reviews.0.is_overdue', true)
        ->assertJsonPath('data.reviews.1.pattern.id', $upcomingPattern->id)
        ->assertJsonPath('data.reviews.1.is_overdue', false);

    expect($response->json('data.reviews'))->toHaveCount(2);
    expect($response->json('data.reviews.0.retention'))->toBeFloat();
    expect($response->json('data.reviews.0.due_date'))->toBeString();
});

it('includes today as the display-timezone date', function (): void {
    $timezone = config('app.display_timezone');

    $this->actingAs($this->user)->getJson('/api/user/schedule')
        ->assertOk()
        ->assertJsonPath('data.today', now()->timezone($timezone)->toDateString());
});

it('excludes states without a due date and other users reviews', function (): void {
    $pattern = Pattern::factory()->create();
    $other = User::factory()->create();

    // No next_review_due: never practiced, so it is not scheduled.
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => null,
    ]);
    // Belongs to another user.
    PatternState::factory()->reviewed()->create([
        'user_id' => $other->id,
        'pattern_id' => $pattern->id,
    ]);

    $this->actingAs($this->user)->getJson('/api/user/schedule')
        ->assertOk()
        ->assertJsonPath('data.reviews', []);
});
