<?php

namespace App\Models;

use App\Models\Concerns\IdentifiedByIdOrSlug;
use App\Services\Catalog\AdoptExternalReports;
use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;
use App\Services\Catalog\ReleaseExternalReports;
use Database\Factories\ProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property ProblemPlatform|null $platform
 */
#[Fillable(['title', 'slug', 'url', 'platform', 'external_id', 'description', 'difficulty', 'rating'])]
class Problem extends Model
{
    /** @use HasFactory<ProblemFactory> */
    use HasFactory;

    use IdentifiedByIdOrSlug;

    /**
     * The slug is the public key: it follows the title whenever the title changes, unless a slug is set
     * explicitly in the same save (factories and seeders do). The judge identity follows the link the same
     * way, unless the platform or the external id is set explicitly in the same save.
     *
     * The identity also drives the candidate inbox, whoever writes the problem (the admin, an approval, a
     * seeder or an import): a problem that gains a judge identity takes over the reports filed on that
     * judge problem from outside the catalog, and a problem that leaves it (re-linked or deleted) hands it
     * back, with the reports it had taken over.
     */
    protected static function booted(): void
    {
        static::saving(function (Problem $problem): void {
            if ($problem->isDirty('title') && ! $problem->isDirty('slug')) {
                $problem->slug = Str::slug($problem->title);
            }

            if ($problem->isDirty('url') && ! $problem->isDirty(['platform', 'external_id'])) {
                $problem->deriveIdentityFromUrl();
            }
        });

        static::created(function (Problem $problem): void {
            if ($problem->external_id !== null) {
                app(AdoptExternalReports::class)->handle($problem);
            }
        });

        // The judge problem it was is released before the one it is now is adopted, while only the old row
        // points here.
        static::updated(function (Problem $problem): void {
            if (! $problem->wasChanged(['platform', 'external_id'])) {
                return;
            }

            app(ReleaseExternalReports::class)->handle($problem);

            if ($problem->external_id !== null) {
                app(AdoptExternalReports::class)->handle($problem);
            }
        });

        // Before the row goes, while the foreign key still points here.
        static::deleting(function (Problem $problem): void {
            app(ReleaseExternalReports::class)->handle($problem);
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
     * The catalog problem whose link points to this judge problem, if any.
     */
    #[Scope]
    protected function withIdentity(Builder $query, ProblemIdentity $identity): void
    {
        $query->where($identity->attributes());
    }

    /**
     * Problems linked to the pattern with this public key (ID or slug).
     */
    #[Scope]
    protected function inPattern(Builder $query, string $patternKey): void
    {
        $query->whereHas('patterns', fn (Builder $patterns) => $patterns->identifiedBy($patternKey));
    }

    protected function casts(): array
    {
        return [
            'platform' => ProblemPlatform::class,
            'rating' => 'integer',
        ];
    }

    /**
     * A recognized judge link sets its platform and id and is stored rebuilt; any other link is `other`, with
     * no id, and keeps the link as written; no link clears both.
     */
    private function deriveIdentityFromUrl(): void
    {
        $identity = $this->url === null ? null : ProblemIdentity::fromUrl($this->url);

        $this->url = $identity?->url() ?? $this->url;
        $this->platform = $identity?->platform ?? ($this->url === null ? null : ProblemPlatform::Other);
        $this->external_id = $identity?->externalId;
    }
}
