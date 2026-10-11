<?php

use App\Models\User;

it('moves a profile on the removed both goal to general and leaves every other profile alone', function (): void {
    $both = User::factory()->practising('both', 'intermediate', ['leetcode', 'codeforces'], ['codeforces' => 1500], [3])->create();
    $competitive = User::factory()->practising('competitive', 'advanced', ['codeforces'])->create();
    $unanswered = User::factory()->create();

    (require database_path('migrations/2026_10_09_004920_convert_both_goal_to_general.php'))->up();

    expect($both->fresh()->practice)->toBe([
        'goal' => 'general',
        'level' => 'intermediate',
        'platforms' => ['leetcode', 'codeforces'],
        'ratings' => ['codeforces' => 1500],
        'known_pattern_ids' => [3],
    ])
        ->and($competitive->fresh()->practice['goal'])->toBe('competitive')
        ->and($unanswered->fresh()->practice)->toBeNull();
});
