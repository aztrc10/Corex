<?php

use App\Models\ExternalProblem;
use App\Models\Problem;
use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\ProblemCandidates;
use App\Services\Catalog\ProblemPlatform;
use Database\Seeders\DatabaseSeeder;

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

it('seeds every catalog problem with the judge identity of its link', function (): void {
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    $twoSum = Problem::where('slug', 'two-sum')->sole();
    expect($twoSum->platform)->toBe(ProblemPlatform::LeetCode)
        ->and($twoSum->external_id)->toBe('two-sum')
        ->and(Problem::whereNotNull('url')->whereNull('platform')->count())->toBe(0);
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
        ['AtCoder dp_a', 3],
    ])->and(Report::count())->toBe($reports);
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
