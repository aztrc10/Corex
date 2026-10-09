<?php

namespace App\Http\Resources;

use App\Models\ExternalProblem;
use App\Models\Pattern;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A judge problem outside the catalog that enough users reported: where it lives, how many people reported it,
 * and which patterns they practised it under.
 */
class ProblemCandidateResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExternalProblem $candidate */
        $candidate = $this->resource['candidate'];
        $identity = $candidate->identity();
        /** @var list<array{pattern: Pattern, votes: int}> $votes */
        $votes = $this->resource['votes'];
        /** @var Carbon $firstReportedAt */
        $firstReportedAt = $this->resource['first_reported_at'];
        /** @var Carbon $lastReportedAt */
        $lastReportedAt = $this->resource['last_reported_at'];

        return [
            /** @var int */
            'id' => $candidate->id,
            /** @var 'leetcode'|'codeforces'|'atcoder'|'cses' */
            'platform' => $identity->platform->value,
            'external_id' => $identity->externalId,
            'url' => $identity->url(),
            'suggested_name' => (string) $this->resource['suggested_name'],
            /** @var int|null */
            'suggested_rating' => $this->resource['suggested_rating'],
            /** @var int */
            'reporters' => $this->resource['reporters'],
            /** @var list<array{pattern: array{id: int, pattern_name: string, slug: string, tier: int}, votes: int}> */
            'votes' => array_map(fn (array $vote): array => [
                'pattern' => [
                    /** @var int */
                    'id' => $vote['pattern']->id,
                    'pattern_name' => $vote['pattern']->name,
                    'slug' => $vote['pattern']->slug,
                    /** @var int */
                    'tier' => $vote['pattern']->tier,
                ],
                /** @var int */
                'votes' => $vote['votes'],
            ], $votes),
            /** @format date-time */
            'first_reported_at' => $firstReportedAt->toJSON(),
            /** @format date-time */
            'last_reported_at' => $lastReportedAt->toJSON(),
        ];
    }
}
