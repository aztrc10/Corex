<?php

use App\Models\Pattern;
use App\Models\User;
use App\Services\Catalog\PrerequisiteGraph;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
*/

it('rejects unauthenticated access to prerequisites', function (): void {
    $pattern = Pattern::factory()->create();

    $this->getJson("/api/admin/patterns/{$pattern->id}/prerequisites")->assertStatus(401);
});

it('forbids regular users from managing prerequisites', function (): void {
    $user = User::factory()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($user)->getJson("/api/admin/patterns/{$pattern->id}/prerequisites")->assertStatus(403);
    $this->actingAs($user)->postJson("/api/admin/patterns/{$pattern->id}/prerequisites", [])->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| List + store
|--------------------------------------------------------------------------
*/

it('lists the prerequisites of a pattern', function (): void {
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);

    $this->actingAs($this->admin)->getJson("/api/admin/patterns/{$pattern->id}/prerequisites")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $prereq->id);
});

it('adds a prerequisite by id', function (): void {
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/prerequisites", [
        'prerequisite_pattern_id' => $prereq->id,
    ])->assertStatus(201)->assertJsonPath('data.id', $prereq->id);

    $this->assertDatabaseHas('pattern_prerequisites', [
        'pattern_id' => $pattern->id,
        'prerequisite_pattern_id' => $prereq->id,
    ]);
});

it('adds a prerequisite when the pattern is addressed by slug', function (): void {
    $pattern = Pattern::factory()->create(['slug' => 'two-pointers']);
    $prereq = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson('/api/admin/patterns/two-pointers/prerequisites', [
        'prerequisite_pattern_id' => $prereq->id,
    ])->assertStatus(201);

    $this->assertDatabaseHas('pattern_prerequisites', [
        'pattern_id' => $pattern->id,
        'prerequisite_pattern_id' => $prereq->id,
    ]);
});

/*
|--------------------------------------------------------------------------
| Store validation
|--------------------------------------------------------------------------
*/

it('rejects a self-referencing prerequisite', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/prerequisites", [
        'prerequisite_pattern_id' => $pattern->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['prerequisite_pattern_id']);
});

it('rejects a duplicate prerequisite', function (): void {
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/prerequisites", [
        'prerequisite_pattern_id' => $prereq->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['prerequisite_pattern_id']);
});

it('rejects a prerequisite that would create a cycle', function (): void {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();
    // A requires B already; making B require A would close a cycle.
    $a->prerequisites()->attach($b->id);

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$b->id}/prerequisites", [
        'prerequisite_pattern_id' => $a->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['prerequisite_pattern_id']);
});

it('rechecks the cycle rule at write time when a concurrent edit lands after validation', function (): void {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();

    // Validation passes, then a concurrent request commits "A requires B" before this write runs.
    $this->app->instance(PrerequisiteGraph::class, new class($a->id, $b->id) extends PrerequisiteGraph
    {
        private bool $validated = false;

        public function __construct(private int $a, private int $b) {}

        public function createsCycle(int $patternId, int $prerequisiteId): bool
        {
            if (! $this->validated) {
                $this->validated = true;
                DB::table('pattern_prerequisites')->insert(['pattern_id' => $this->a, 'prerequisite_pattern_id' => $this->b]);

                return false;
            }

            return parent::createsCycle($patternId, $prerequisiteId);
        }
    });

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$b->id}/prerequisites", [
        'prerequisite_pattern_id' => $a->id,
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.prerequisite_pattern_id.0', PrerequisiteGraph::CYCLE_MESSAGE);

    $this->assertDatabaseMissing('pattern_prerequisites', ['pattern_id' => $b->id, 'prerequisite_pattern_id' => $a->id]);
});

it('rejects a non-existent prerequisite and 404s a missing pattern', function (): void {
    $pattern = Pattern::factory()->create();

    $this->actingAs($this->admin)->postJson("/api/admin/patterns/{$pattern->id}/prerequisites", [
        'prerequisite_pattern_id' => 999999,
    ])->assertStatus(422)->assertJsonValidationErrors(['prerequisite_pattern_id']);

    $this->actingAs($this->admin)->postJson('/api/admin/patterns/999999/prerequisites', [
        'prerequisite_pattern_id' => $pattern->id,
    ])->assertStatus(404)->assertJsonPath('type', 'https://corex.app/problems/not-found');
});

/*
|--------------------------------------------------------------------------
| Update (re-point) + destroy
|--------------------------------------------------------------------------
*/

it('re-points a prerequisite to another pattern', function (): void {
    $pattern = Pattern::factory()->create();
    $old = Pattern::factory()->create();
    $new = Pattern::factory()->create();
    $pattern->prerequisites()->attach($old->id);

    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$pattern->id}/prerequisites/{$old->id}", [
        'prerequisite_pattern_id' => $new->id,
    ])->assertOk()->assertJsonPath('data.id', $new->id);

    $this->assertDatabaseMissing('pattern_prerequisites', [
        'pattern_id' => $pattern->id, 'prerequisite_pattern_id' => $old->id,
    ]);
    $this->assertDatabaseHas('pattern_prerequisites', [
        'pattern_id' => $pattern->id, 'prerequisite_pattern_id' => $new->id,
    ]);
});

it('404s when re-pointing an edge that does not exist', function (): void {
    $pattern = Pattern::factory()->create();
    $notLinked = Pattern::factory()->create();
    $new = Pattern::factory()->create();

    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$pattern->id}/prerequisites/{$notLinked->id}", [
        'prerequisite_pattern_id' => $new->id,
    ])->assertStatus(404);
});

it('rejects re-pointing to a target that would create a cycle', function (): void {
    $pattern = Pattern::factory()->create();
    $old = Pattern::factory()->create();
    $c = Pattern::factory()->create();
    $pattern->prerequisites()->attach($old->id); // pattern requires old
    $c->prerequisites()->attach($pattern->id);   // c requires pattern

    // Re-point pattern's edge to require C → but C requires pattern → cycle.
    $this->actingAs($this->admin)->patchJson("/api/admin/patterns/{$pattern->id}/prerequisites/{$old->id}", [
        'prerequisite_pattern_id' => $c->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['prerequisite_pattern_id']);
});

it('removes a prerequisite', function (): void {
    $pattern = Pattern::factory()->create();
    $prereq = Pattern::factory()->create();
    $pattern->prerequisites()->attach($prereq->id);

    $this->actingAs($this->admin)->deleteJson("/api/admin/patterns/{$pattern->id}/prerequisites/{$prereq->id}")
        ->assertOk()->assertJsonPath('message', 'Prerequisito eliminado correctamente.');

    $this->assertDatabaseMissing('pattern_prerequisites', [
        'pattern_id' => $pattern->id, 'prerequisite_pattern_id' => $prereq->id,
    ]);

    $this->actingAs($this->admin)->deleteJson("/api/admin/patterns/{$pattern->id}/prerequisites/{$prereq->id}")
        ->assertStatus(404);
});
