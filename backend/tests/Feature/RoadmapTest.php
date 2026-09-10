<?php

use App\Models\Pattern;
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
                'nodes' => [['id', 'name', 'slug', 'tier', 'sort_order']],
                'edges',
            ],
        ])
        ->assertJsonCount(3, 'data.nodes')
        ->assertJsonCount(0, 'data.edges');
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
