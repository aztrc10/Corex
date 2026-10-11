<?php

namespace App\Models;

use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Database\Factories\PatternStateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read float|null $retention
 * @property-read 'building'|'fragile'|'growing'|'solid' $strength
 */
#[Fillable([
    'pattern_id',
    'stability',
    'difficulty',
    'state',
    'step',
    'last_review',
    'next_review_due',
    'natural_due',
    'retrievability',
])]
class PatternState extends Model
{
    /** @use HasFactory<PatternStateFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }

    /**
     * The share of the pattern the user still remembers right now, from the FSRS forgetting curve. Null
     * before the first review.
     */
    protected function retention(): Attribute
    {
        return Attribute::get(fn (): ?float => Retrievability::at($this->stability, $this->last_review, now()));
    }

    /**
     * The pattern's memory health, derived from its FSRS state and stability.
     */
    protected function strength(): Attribute
    {
        return Attribute::get(fn (): string => PatternStrength::for($this->state, $this->stability));
    }

    protected function casts(): array
    {
        return [
            'stability' => 'float',
            'difficulty' => 'float',
            'retrievability' => 'float',
            'step' => 'integer',
            'last_review' => 'datetime',
            'next_review_due' => 'datetime',
            'natural_due' => 'datetime',
        ];
    }
}
