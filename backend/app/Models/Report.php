<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['problem_id', 'external_problem_id', 'problem_title', 'problem_rating', 'pattern_id', 'result', 'review_duration'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * Reports are immutable: they only ever carry a creation timestamp.
     */
    public const UPDATED_AT = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    /**
     * The judge problem outside the catalog this report names. Kept after the admin approves it, when
     * problem_id is set too, as the record of where the catalog problem came from.
     */
    public function externalProblem(): BelongsTo
    {
        return $this->belongsTo(ExternalProblem::class);
    }

    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }

    /**
     * The reporter's current memory state for this report's pattern. The key is (user, pattern), so every
     * load must constrain it to the owner: `with(['currentPatternState' => fn ($q) => $q->whereBelongsTo($user)])`.
     */
    public function currentPatternState(): HasOne
    {
        return $this->hasOne(PatternState::class, 'pattern_id', 'pattern_id');
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
