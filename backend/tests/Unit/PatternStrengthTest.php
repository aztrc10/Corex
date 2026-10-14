<?php

use App\Services\Fsrs\PatternStrength;

it('labels a reviewed pattern by its stability', function (?float $stability, string $expected): void {
    expect(PatternStrength::for('review', $stability))->toBe($expected);
})->with([
    'no memory measured yet' => [null, 'building'],
    'a first failed attempt' => [0.21, 'building'],
    'a first hinted attempt' => [1.29, 'building'],
    'a first solved attempt' => [2.31, 'building'],
    'just below the fragile threshold' => [2.99, 'building'],
    'exactly at the fragile threshold' => [3.0, 'fragile'],
    'just below the growing threshold' => [6.99, 'fragile'],
    'a first easy attempt' => [8.3, 'growing'],
    'just below the solid threshold' => [20.99, 'growing'],
    'exactly at the solid threshold' => [21.0, 'solid'],
    'stable past the interval cap' => [400.0, 'solid'],
]);

it('keeps a pattern saved in a minute step building, however stable', function (string $state): void {
    expect(PatternStrength::for($state, 30.0))->toBe('building');
})->with(['learning', 'relearning']);
