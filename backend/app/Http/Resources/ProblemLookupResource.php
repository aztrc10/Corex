<?php

namespace App\Http\Resources;

use App\Models\Problem;
use App\Services\Catalog\ProblemIdentity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a pasted link points to: the judge problem, its rebuilt link, a name to start from, and the catalog
 * problem when it is already there.
 */
class ProblemLookupResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ProblemIdentity $identity */
        $identity = $this->resource['identity'];
        /** @var Problem|null $problem */
        $problem = $this->resource['problem'];

        return [
            /** @var 'leetcode'|'codeforces'|'atcoder'|'cses' */
            'platform' => $identity->platform->value,
            'external_id' => $identity->externalId,
            'url' => $identity->url(),
            'suggested_name' => $identity->label(),
            'problem' => $problem === null ? null : new ProblemResource($problem),
        ];
    }
}
