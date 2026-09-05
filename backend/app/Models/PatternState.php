<?php

namespace App\Models;

use Database\Factories\PatternStateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'pattern_id',
    'stability',
    'difficulty',
    'state',
    'step',
    'last_review',
    'next_review_due',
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

    protected function casts(): array
    {
        return [
            'stability' => 'float',
            'difficulty' => 'float',
            'retrievability' => 'float',
            'step' => 'integer',
            'last_review' => 'datetime',
            'next_review_due' => 'datetime',
        ];
    }
}
