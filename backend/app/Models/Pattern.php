<?php

namespace App\Models;

use App\Models\Concerns\IdentifiedByIdOrSlug;
use Database\Factories\PatternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'tier', 'track', 'description', 'sort_order'])]
class Pattern extends Model
{
    /** @use HasFactory<PatternFactory> */
    use HasFactory;

    use IdentifiedByIdOrSlug;

    /**
     * Who practises the pattern. `both` patterns belong to every goal.
     *
     * @var list<string>
     */
    public const TRACKS = ['interview', 'competitive', 'both'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'track' => 'both',
    ];

    /**
     * The slug is the public key: it follows the name whenever the name changes, unless a slug is set
     * explicitly in the same save (factories and seeders do).
     */
    protected static function booted(): void
    {
        static::saving(function (Pattern $pattern): void {
            if ($pattern->isDirty('name') && ! $pattern->isDirty('slug')) {
                $pattern->slug = Str::slug($pattern->name);
            }
        });
    }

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

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * The patterns of one goal: those of its track and of both, up to the goal's target tier when it has one, plus
     * any the user already practised, so a memory they have is never hidden by the goal they chose.
     */
    #[Scope]
    protected function forTrack(Builder $query, string $track, int $userId, ?int $maxTier = null): void
    {
        $query->where(fn (Builder $scoped) => $scoped
            ->where(fn (Builder $inGoal) => $inGoal
                ->whereIn('patterns.track', [$track, 'both'])
                ->when($maxTier, fn (Builder $capped, int $tier) => $capped->where('patterns.tier', '<=', $tier)))
            ->orWhereHas('states', fn (Builder $states) => $states->where('user_id', $userId)));
    }

    /**
     * A `{prerequisite}` nested under `{pattern}` resolves only among this pattern's prerequisites.
     *
     * @param  string  $childType
     * @param  mixed  $value
     * @param  string|null  $field
     */
    protected function resolveChildRouteBindingQuery($childType, $value, $field): BelongsToMany
    {
        return $this->prerequisites()->identifiedBy((string) $value);
    }

    protected function casts(): array
    {
        return [
            'tier' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
