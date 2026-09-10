<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;

it('rejects unauthenticated access to the overview', function (): void {
    $this->getJson('/api/user/overview')->assertStatus(401);
});

it('returns zeroed metrics and no last pattern for a fresh user', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.metrics.patterns_started', 0)
        ->assertJsonPath('data.metrics.due_now', 0)
        ->assertJsonPath('data.metrics.total_reports', 0)
        ->assertJsonPath('data.last_practiced', null);
});

it('summarizes the user metrics and their last practiced pattern', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problem = Problem::factory()->create();
    $pattern->problems()->attach($problem);

    // An overdue state (due_now should count it) that is fragile.
    PatternState::factory()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'state' => 'review',
        'stability' => 2.0,
        'next_review_due' => now()->subDay(),
    ]);
    Report::factory()->create([
        'user_id' => $user->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => 'solved',
    ]);

    $this->actingAs($user)->getJson('/api/user/overview')
        ->assertOk()
        ->assertJsonPath('data.metrics.patterns_started', 1)
        ->assertJsonPath('data.metrics.due_now', 1)
        ->assertJsonPath('data.metrics.total_reports', 1)
        ->assertJsonPath('data.strength_breakdown.fragile', 1)
        ->assertJsonPath('data.last_practiced.pattern.id', $pattern->id)
        ->assertJsonPath('data.last_practiced.state.state', 'review');
});
