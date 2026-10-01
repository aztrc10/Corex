<?php

namespace App\Models\Concerns;

use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A catalog model reachable by its public key: a canonical numeric ID or a slug, with ID precedence.
 */
trait IdentifiedByIdOrSlug
{
    /**
     * Resolve the public catalog key as an ID or slug, preserving ID precedence.
     */
    #[Scope]
    protected function identifiedBy(Builder $query, string $key): void
    {
        $query->where($this->identifierColumn($key), $key);
    }

    /**
     * Route parameters use the same public key, unless a route names an explicit binding field.
     *
     * @param  BuilderContract  $query
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): BuilderContract
    {
        if ($field !== null) {
            return parent::resolveRouteBindingQuery($query, $value, $field);
        }

        return $query->where($this->identifierColumn((string) $value), $value);
    }

    /**
     * Only a canonical id (digits, no sign, spaces or leading zeros, within the bigint range) is compared
     * against the key column; anything else is a slug. `1.5` or `1e2` compared as an id would make Postgres
     * reject the query instead of finding nothing.
     */
    private function identifierColumn(string $key): string
    {
        $isId = ctype_digit($key) && (string) (int) $key === $key;

        return $this->qualifyColumn($isId ? $this->getKeyName() : 'slug');
    }
}
