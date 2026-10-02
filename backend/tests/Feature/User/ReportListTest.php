<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->pattern = Pattern::factory()->create();
    $this->problem = Problem::factory()->create();
    $this->pattern->problems()->attach($this->problem);
});

function makeReport(User $user, Pattern $pattern, Problem $problem, string $result, ?string $createdAt = null): Report
{
    return Report::factory()->create([
        'user_id' => $user->id,
        'problem_id' => $problem->id,
        'pattern_id' => $pattern->id,
        'result' => $result,
        'created_at' => $createdAt ?? now(),
    ]);
}

it('rejects unauthenticated access to reports', function (): void {
    $this->getJson('/api/user/reports')->assertStatus(401);
});

it('lists only the reports of the authenticated user', function (): void {
    makeReport($this->user, $this->pattern, $this->problem, 'solved');

    $other = User::factory()->create();
    makeReport($other, $this->pattern, $this->problem, 'failed');

    $this->actingAs($this->user)->getJson('/api/user/reports')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'result', 'created_at', 'problem', 'pattern']],
            'links',
            'meta',
            'message',
        ])
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pattern.id', $this->pattern->id);
});

it('orders reports latest first by default and oldest when asked', function (): void {
    $older = makeReport($this->user, $this->pattern, $this->problem, 'solved', now()->subDays(3)->toDateTimeString());
    $newer = makeReport($this->user, $this->pattern, $this->problem, 'failed', now()->toDateTimeString());

    $this->actingAs($this->user)->getJson('/api/user/reports')
        ->assertOk()->assertJsonPath('data.0.id', $newer->id);

    $this->actingAs($this->user)->getJson('/api/user/reports?order=oldest')
        ->assertOk()->assertJsonPath('data.0.id', $older->id);
});

it('filters reports by date range and result', function (): void {
    makeReport($this->user, $this->pattern, $this->problem, 'solved', '2026-09-01 10:00:00');
    makeReport($this->user, $this->pattern, $this->problem, 'failed', '2026-09-10 10:00:00');

    $this->actingAs($this->user)->getJson('/api/user/reports?from=2026-09-05&to=2026-09-15')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.result', 'failed');

    $this->actingAs($this->user)->getJson('/api/user/reports?result=solved')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.result', 'solved');
});

it('filters reports by calendar day in the display timezone', function (): void {
    config(['app.display_timezone' => 'America/Mexico_City']);

    // 20:00 on Oct 1 in Mexico City is already Oct 2 in UTC.
    makeReport($this->user, $this->pattern, $this->problem, 'solved', '2026-10-02 02:00:00');

    $this->actingAs($this->user)->getJson('/api/user/reports?from=2026-10-01&to=2026-10-01')
        ->assertOk()->assertJsonCount(1, 'data');

    $this->actingAs($this->user)->getJson('/api/user/reports?from=2026-10-02&to=2026-10-02')
        ->assertOk()->assertJsonCount(0, 'data');
});

it('enriches each report with the user current pattern state', function (): void {
    makeReport($this->user, $this->pattern, $this->problem, 'solved');
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $this->pattern->id,
        'state' => 'review',
        'stability' => 4.9,
    ]);

    $this->actingAs($this->user)->getJson('/api/user/reports')
        ->assertOk()
        ->assertJsonPath('data.0.pattern_state.state', 'review')
        ->assertJsonPath('data.0.pattern_state.stability', 4.9)
        ->assertJsonPath('data.0.pattern_state.strength', 'fragile');
});

it('validates the report filters', function (): void {
    $this->actingAs($this->user)->getJson('/api/user/reports?order=sideways')
        ->assertStatus(422)->assertJsonValidationErrors(['order']);

    $this->actingAs($this->user)->getJson('/api/user/reports?from=not-a-date')
        ->assertStatus(422)->assertJsonValidationErrors(['from']);
});

it('exposes the current retention of the pattern on the list and the detail', function (): void {
    $report = makeReport($this->user, $this->pattern, $this->problem, 'solved');
    // Reviewed exactly `stability` days ago, so retention sits at ~90%.
    PatternState::factory()->create([
        'user_id' => $this->user->id,
        'pattern_id' => $this->pattern->id,
        'state' => 'review',
        'step' => null,
        'stability' => 10.0,
        'last_review' => now()->subDays(10),
        'next_review_due' => now()->addDay(),
    ]);

    $list = $this->actingAs($this->user)->getJson('/api/user/reports')->assertOk();
    $detail = $this->actingAs($this->user)->getJson("/api/user/reports/{$report->id}")->assertOk();

    expect($list->json('data.0.pattern_state.retention'))->toEqualWithDelta(0.9, 0.01)
        ->and($detail->json('data.pattern_state.retention'))->toEqualWithDelta(0.9, 0.01);
});

it('lists reports on problems outside the catalog next to catalog ones', function (): void {
    makeReport($this->user, $this->pattern, $this->problem, 'solved', now()->subDay()->toDateTimeString());
    Report::factory()->external(ExternalProblem::factory()->create(['platform' => 'cses', 'external_id' => '1640']))
        ->create(['user_id' => $this->user->id, 'pattern_id' => $this->pattern->id]);

    $this->actingAs($this->user)->getJson('/api/user/reports')
        ->assertOk()
        ->assertJsonPath('data.0.problem.source', 'external')
        ->assertJsonPath('data.0.problem.problem_name', 'CSES 1640')
        ->assertJsonPath('data.0.problem.url', 'https://cses.fi/problemset/task/1640')
        ->assertJsonPath('data.1.problem.source', 'catalog')
        ->assertJsonPath('data.1.problem.id', $this->problem->id);
});
