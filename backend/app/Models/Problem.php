<?php

namespace App\Models;

use App\Models\Concerns\IdentifiedByIdOrSlug;
use Database\Factories\ProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'url', 'description', 'difficulty'])]
class Problem extends Model
{
    /** @use HasFactory<ProblemFactory> */
    use HasFactory;

    use IdentifiedByIdOrSlug;

    /**
     * The slug is the public key: it follows the title whenever the title changes, unless a slug is set
     * explicitly in the same save (factories and seeders do).
     */
    protected static function booted(): void
    {
        static::saving(function (Problem $problem): void {
            if ($problem->isDirty('title') && ! $problem->isDirty('slug')) {
                $problem->slug = Str::slug($problem->title);
            }
        });
    }

    public function patterns(): BelongsToMany
    {
        return $this->belongsToMany(Pattern::class, 'pattern_problem');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Problems linked to the pattern with this public key (ID or slug).
     */
    #[Scope]
    protected function inPattern(Builder $query, string $patternKey): void
    {
        $query->whereHas('patterns', fn (Builder $patterns) => $patterns->identifiedBy($patternKey));
    }
}
