<?php

namespace App\Models;

use Database\Factories\PatternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'tier', 'description', 'sort_order'])]
class Pattern extends Model
{
    /** @use HasFactory<PatternFactory> */
    use HasFactory;

    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class, 'pattern_problem');
    }

    /**
     * Patterns that must be mastered before this one.
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'pattern_prerequisites',
            'pattern_id',
            'prerequisite_pattern_id'
        );
    }

    /**
     * Patterns that list this one as a prerequisite.
     */
    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'pattern_prerequisites',
            'prerequisite_pattern_id',
            'pattern_id'
        );
    }

    public function states(): HasMany
    {
        return $this->hasMany(PatternState::class);
    }

    protected function casts(): array
    {
        return [
            'tier' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
