<?php

namespace App\Services\Catalog;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keeps the pattern prerequisite graph acyclic. Validation checks it up front for a friendly 422;
 * writes check it again inside a shared lock so two concurrent admin edits cannot close a cycle.
 */
class PrerequisiteGraph
{
    public const CYCLE_MESSAGE = 'Eso crearía un ciclo de prerequisitos.';

    /**
     * Adding "pattern requires prerequisite" closes a cycle if the prerequisite already
     * (transitively) requires the pattern. Walk the prerequisite chain from the prerequisite.
     */
    public function createsCycle(int $patternId, int $prerequisiteId): bool
    {
        $visited = [];
        $stack = [$prerequisiteId];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $patternId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            $parents = DB::table('pattern_prerequisites')
                ->where('pattern_id', $current)
                ->pluck('prerequisite_pattern_id')
                ->all();

            foreach ($parents as $parent) {
                $stack[] = (int) $parent;
            }
        }

        return false;
    }

    /**
     * Serialize every prerequisite write and re-check the cycle rule right before committing it.
     *
     * @param  callable(): void  $write
     *
     * @throws ValidationException when the edge would close a cycle at write time.
     * @throws LockTimeoutException when another prerequisite write still holds the graph lock.
     */
    public function writeWithoutCycle(int $patternId, int $prerequisiteId, callable $write): void
    {
        Cache::lock('pattern-prerequisites', 10)->block(5, function () use ($patternId, $prerequisiteId, $write): void {
            DB::transaction(function () use ($patternId, $prerequisiteId, $write): void {
                if ($this->createsCycle($patternId, $prerequisiteId)) {
                    throw ValidationException::withMessages(['prerequisite_pattern_id' => [self::CYCLE_MESSAGE]]);
                }

                $write();
            });
        });
    }
}
