<?php

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\PrerequisiteGraph;
use App\Services\Catalog\ProblemCandidates;
use App\Services\Catalog\ProblemIdentity;
use App\Services\Catalog\ProblemPlatform;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

it('never seeds the demo accounts outside local and testing', function (): void {
    $this->app['env'] = 'production';

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(User::query()->whereIn('email', ['admin@corex.test', 'user@corex.test'])->exists())->toBeFalse()
        ->and(ExternalProblem::count())->toBe(0);
});

it('seeds the demo accounts in local', function (): void {
    $this->app['env'] = 'local';

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(User::query()->where('email', 'admin@corex.test')->value('role'))->toBe('admin');
});

it('seeds every pattern of tiers 1 to 5 with at least six problems', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(Pattern::query()->distinct()->orderBy('tier')->pluck('tier')->all())->toBe([1, 2, 3, 4, 5])
        ->and(Pattern::query()->has('problems', '<', 6)->pluck('slug')->all())->toBe([]);
});

it('seeds each pattern with problems from the judges of its track', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $wrong = Pattern::query()->with('problems')->get()->filter(function (Pattern $pattern): bool {
        $leetCode = $pattern->problems->where('platform', ProblemPlatform::LeetCode)->count();
        $others = $pattern->problems->count() - $leetCode;

        return match ($pattern->track) {
            'interview' => $others > 0,
            'competitive' => $others < 4,
            'both' => $leetCode < 2 || $others < 2,
        };
    });

    expect($wrong->pluck('slug')->all())->toBe([]);
});

it('gives every pattern of tiers 1 and 2 an easy problem to start with', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $withoutEasy = Pattern::query()
        ->where('tier', '<=', 2)
        ->whereDoesntHave('problems', fn ($problems) => $problems->where('difficulty', 'easy'))
        ->pluck('slug');

    expect($withoutEasy->all())->toBe([]);
});

it('links a problem to every pattern that solves it', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $sumOfTwoValues = Problem::withIdentity(new ProblemIdentity(ProblemPlatform::Cses, '1640'))->sole();

    expect($sumOfTwoValues->patterns()->pluck('slug')->all())->toEqualCanonicalizing(['two-pointers', 'hashmap-hashset']);
});

it('keeps the rating of the judges that have one and derives the difficulty from it', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $problem = fn (ProblemPlatform $platform, string $id): Problem => Problem::withIdentity(new ProblemIdentity($platform, $id))->sole();

    expect($problem(ProblemPlatform::Codeforces, '13E')->only(['rating', 'difficulty']))->toBe(['rating' => 2700, 'difficulty' => 'hard'])
        ->and($problem(ProblemPlatform::AtCoder, 'abc137/abc137_c')->only(['rating', 'difficulty']))->toBe(['rating' => 597, 'difficulty' => 'easy'])
        ->and($problem(ProblemPlatform::AtCoder, 'dp/dp_a')->only(['rating', 'difficulty']))->toBe(['rating' => null, 'difficulty' => 'easy'])
        ->and(Problem::where('platform', ProblemPlatform::Codeforces)->whereNull('rating')->pluck('title')->all())->toBe([])
        ->and(Problem::whereIn('platform', [ProblemPlatform::LeetCode, ProblemPlatform::Cses])->whereNotNull('rating')->pluck('title')->all())->toBe([]);
});

it('seeds every catalog problem with a difficulty and a link that rebuilds its judge identity', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $twoSum = Problem::where('slug', 'two-sum')->sole();
    $broken = Problem::query()->get()->reject(fn (Problem $problem): bool => $problem->difficulty !== null
        && ProblemIdentity::fromUrl((string) $problem->url)?->attributes() === [
            'platform' => $problem->platform?->value,
            'external_id' => $problem->external_id,
        ]);

    expect($twoSum->platform)->toBe(ProblemPlatform::LeetCode)
        ->and($twoSum->external_id)->toBe('two-sum')
        ->and($broken->pluck('title')->all())->toBe([]);
});

it('seeds prerequisites that never point to a higher tier, close a cycle, nor leave the track', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();
    $graph = app(PrerequisiteGraph::class);
    $leavesTrack = fn (Pattern $pattern, Pattern $prerequisite): bool => $prerequisite->track !== 'both'
        && $prerequisite->track !== $pattern->track;

    $wrong = Pattern::query()->with('prerequisites')->get()
        ->flatMap(fn (Pattern $pattern) => $pattern->prerequisites
            ->filter(fn (Pattern $prerequisite): bool => $prerequisite->tier > $pattern->tier
                || $leavesTrack($pattern, $prerequisite)
                || $graph->createsCycle($pattern->id, $prerequisite->id))
            ->map(fn (Pattern $prerequisite): string => "{$pattern->slug} <- {$prerequisite->slug}"));

    expect(DB::table('pattern_prerequisites')->count())->toBeGreaterThan(0)
        ->and($wrong->all())->toBe([]);
});

it('seeds the catalog again without duplicating anything', function (): void {
    $seed = fn () => app(DatabaseSeeder::class)->setContainer(app())->__invoke();
    $counts = fn (): array => [
        Pattern::count(),
        Problem::count(),
        DB::table('pattern_problem')->count(),
        DB::table('pattern_prerequisites')->count(),
    ];

    $seed();
    $first = $counts();
    $seed();

    expect($counts())->toBe($first);
});

it('seeds problem candidates in local that exercise every inbox rule, without duplicates on a rerun', function (): void {
    $this->app['env'] = 'local';
    config(['app.candidate_min_reporters' => 3]);
    $seed = fn () => app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $seed();
    $reports = Report::count();
    $seed();

    $inbox = collect(app(ProblemCandidates::class)->paginate()->items())
        ->map(fn (array $item): array => [$item['candidate']->identity()->label(), $item['reporters']])
        ->all();

    expect($inbox)->toBe([
        ['Codeforces 1850A', 4],
        ['Jump Game Vi', 3],
        ['AtCoder dp_b', 3],
    ])->and(Report::count())->toBe($reports);
});

it('seeds problem candidates only for problems outside the catalog', function (): void {
    $this->app['env'] = 'local';

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $inCatalog = ExternalProblem::query()->get()->filter(
        fn (ExternalProblem $candidate): bool => Problem::query()->withIdentity($candidate->identity())->exists(),
    );

    expect(ExternalProblem::count())->toBeGreaterThan(0)
        ->and($inCatalog->map->identity()->map->label()->values()->all())->toBe([]);
});

it('keeps what the admin reviewed when the seeder runs again', function (): void {
    $this->app['env'] = 'local';
    $seed = fn () => app(DatabaseSeeder::class)->setContainer(app())->__invoke();
    $seed();
    $candidate = ExternalProblem::where(['platform' => 'codeforces', 'external_id' => '1850A'])->sole();
    $admin = User::where('email', 'admin@corex.test')->sole();
    $this->actingAs($admin)->postJson("/api/admin/problem-candidates/{$candidate->id}/approve", [
        'problem_name' => 'To My Critics',
        'pattern_ids' => [Report::where('external_problem_id', $candidate->id)->value('pattern_id')],
    ])->assertCreated();
    $reports = Report::count();

    $seed();

    expect($candidate->fresh()->status)->toBe(ExternalProblem::APPROVED)
        ->and(Report::count())->toBe($reports);
});
