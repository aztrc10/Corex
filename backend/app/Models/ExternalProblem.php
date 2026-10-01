<?php

namespace App\Models;

use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;
use Database\Factories\ExternalProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A judge problem users reported that is not in the catalog. It becomes a candidate once enough distinct users
 * reported it, and leaves the inbox when the admin approves it into the catalog (problem_id) or rejects it.
 *
 * @property ProblemPlatform $platform
 */
#[Fillable(['platform', 'external_id', 'status', 'problem_id', 'reviewed_at'])]
class ExternalProblem extends Model
{
    /** @use HasFactory<ExternalProblemFactory> */
    use HasFactory;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public function identity(): ProblemIdentity
    {
        return new ProblemIdentity($this->platform, $this->external_id);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    protected function casts(): array
    {
        return [
            'platform' => ProblemPlatform::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
