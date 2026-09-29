<?php

namespace App\Services\Catalog;

use App\Exceptions\ResourceInUseException;
use App\Models\Pattern;
use App\Models\Problem;
use Illuminate\Database\QueryException;

/**
 * Deletes a catalog pattern or problem unless users have reported attempts on it: reports are their
 * learning history, so the foreign keys refuse to cascade and this answers a 409 instead.
 */
final class DeleteCatalogEntry
{
    /**
     * @throws ResourceInUseException when users have reported attempts on the entry.
     */
    public function handle(Pattern|Problem $entry): void
    {
        if ($entry->reports()->exists()) {
            throw new ResourceInUseException($this->inUseReason($entry));
        }

        try {
            $entry->delete();
        } catch (QueryException $exception) {
            // A report landed between the check and the delete, and its foreign key refused the delete.
            if (! str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }

            throw new ResourceInUseException($this->inUseReason($entry), $exception);
        }
    }

    private function inUseReason(Pattern|Problem $entry): string
    {
        return $entry instanceof Pattern
            ? 'No se puede eliminar el patrón porque tiene reportes de usuarios; se conservan como su historial.'
            : 'No se puede eliminar el problema porque tiene reportes de usuarios; se conservan como su historial.';
    }
}
