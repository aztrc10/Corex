<?php

use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Problem;
use App\Models\User;

it('rejects unauthenticated access to the roadmap', function (): void {
    $this->getJson('/api/user/roadmap')->assertStatus(401);
});

it('returns every pattern as a node with no edges when there are no prerequisites', function (): void {
    $user = User::factory()->create();
    Pattern::factory()->count(3)->create();

    $this->actingAs($user)->getJson('/api/user/roadmap')
        ->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => [
                'nodes' => [['id', 'name', 'slug', 'tier', 'track', 'sort_order', 'description', 'problems_count', 'state']],
                'edges',
            ],
        ])
        ->assertJsonCount(3, 'data.nodes')
        ->assertJsonCount(0, 'data.edges');
});

it('tells each node who practises it, so the client can show the caller only their track', function (): void {
    $user = User::factory()->create();
    $linkedList = Pattern::factory()->interviewOnly()->create();
    $segmentTree = Pattern::factory()->competitiveOnly()->create();

    $nodes = collect($this->actingAs($user)->getJson('/api/user/roadmap')->assertOk()->json('data.nodes'))->pluck('track', 'id');

    expect($nodes->all())->toEqual([$linkedList->id => 'interview', $segmentTree->id => 'competitive']);
});

it('exposes prerequisites as edges', function (): void {
    $user = User::factory()->create();
    $hashmap = Pattern::factory()->tier(1)->create(['name' => 'HashMap', 'slug' => 'hashmap']);
    $twoPointers = Pattern::factory()->tier(1)->create(['name' => 'Two Pointers', 'slug' => 'two-pointers']);
    $sliding = Pattern::factory()->tier(1)->create(['name' => 'Sliding Window', 'slug' => 'sliding-window']);

    // two-pointers requires hashmap; sliding-window requires two-pointers
    $twoPointers->prerequisites()->attach($hashmap->id);
    $sliding->prerequisites()->attach($twoPointers->id);

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')
        ->assertOk()
        ->assertJsonCount(3, 'data.nodes')
        ->assertJsonCount(2, 'data.edges');

    $edges = $response->json('data.edges');
    expect($edges)->toContain(['pattern_id' => $twoPointers->id, 'prerequisite_pattern_id' => $hashmap->id])
        ->and($edges)->toContain(['pattern_id' => $sliding->id, 'prerequisite_pattern_id' => $twoPointers->id]);
});

it('reports state as null for a pattern the user never practiced', function (): void {
    $user = User::factory()->create();
    Pattern::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();

    expect($response->json('data.nodes.0.state'))->toBeNull();
});

it('carries the caller strength, retention and due date on a practiced pattern', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    PatternState::factory()->reviewed()->create([
        'user_id' => $user->id,
        'pattern_id' => $pattern->id,
        'next_review_due' => now()->subDay(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();

    $node = collect($response->json('data.nodes'))->firstWhere('id', $pattern->id);

    expect($node['state'])->not->toBeNull()
        ->and($node['state']['strength'])->toBeIn(['fragile', 'growing', 'solid'])
        ->and($node['state']['retention'])->toBeFloat()
        ->and($node['state']['is_overdue'])->toBeTrue()
        ->and($node['state']['next_review_due'])->toBeString();
});

it('does not leak another user state into the caller roadmap', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $pattern = Pattern::factory()->create();

    PatternState::factory()->reviewed()->create([
        'user_id' => $other->id,
        'pattern_id' => $pattern->id,
    ]);

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();

    $node = collect($response->json('data.nodes'))->firstWhere('id', $pattern->id);

    expect($node['state'])->toBeNull();
});

it('counts the problems linked to each pattern', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();
    $problems = Problem::factory()->count(4)->create();
    $pattern->problems()->attach($problems->pluck('id'));

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();

    $node = collect($response->json('data.nodes'))->firstWhere('id', $pattern->id);

    expect($node['problems_count'])->toBe(4);
});

it('carries the pattern description, for the detail panel', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create(['description' => 'Dos punteros sobre una lista ordenada.']);

    $response = $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();

    $node = collect($response->json('data.nodes'))->firstWhere('id', $pattern->id);

    expect($node['description'])->toBe('Dos punteros sobre una lista ordenada.');
});
