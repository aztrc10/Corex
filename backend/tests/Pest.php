<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\PostgresTestCase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(PostgresTestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Postgres');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A canned FSRS microservice response (matches the /review contract).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function fsrsResponse(array $overrides = []): array
{
    return array_merge([
        'state' => 'review',
        'step' => null,
        'stability' => 12.4,
        'difficulty' => 6.7,
        'next_review_due' => '2026-09-18T10:00:00Z',
        'last_review' => '2026-09-06T10:00:00Z',
        'retrievability' => 1.0,
        'retrievability_before' => 0.87,
    ], $overrides);
}
