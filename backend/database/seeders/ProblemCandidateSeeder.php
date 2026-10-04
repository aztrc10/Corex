<?php

namespace Database\Seeders;

use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Report;
use App\Models\User;
use App\Services\Catalog\ProblemIdentity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local demo data for the candidate inbox: reports on problems outside the catalog that exercise every
 * counting rule. With the default threshold of 3, Admin › Candidatos shows exactly three candidates. Every link
 * stays outside the seeded catalog, or its reports would be candidates for a problem the catalog already has.
 *
 * Demo accounts only (password "password"). Safe to run again: nothing is duplicated, and candidates the
 * admin already approved or rejected stay that way. `migrate:fresh --seed` starts over.
 */
class ProblemCandidateSeeder extends Seeder
{
    /**
     * Each report is [username, pattern slug, optional title].
     *
     * @var list<array{url: string|null, reports: list<array{0: string, 1: string, 2?: string}>, status?: string}>
     */
    private array $scenarios = [
        // Candidate: 4 reporters, votes split between two patterns, most used title wins.
        [
            'url' => 'https://codeforces.com/contest/1850/problem/A',
            'reports' => [
                ['candidato1', 'greedy', 'To My Critics'],
                ['candidato2', 'greedy', 'To My Critics'],
                ['candidato3', 'greedy', 'Critics'],
                ['candidato4', 'two-pointers'],
            ],
        ],
        // Candidate: 3 reporters with no title, so the inbox names it after its link.
        [
            'url' => 'https://leetcode.com/problems/jump-game-vi/description/',
            'reports' => [
                ['candidato1', 'dynamic-programming'],
                ['candidato2', 'dynamic-programming'],
                ['candidato5', 'sliding-window'],
            ],
        ],
        // Candidate: 3 reporters, the same user twice counts once.
        [
            'url' => 'https://atcoder.jp/contests/dp/tasks/dp_b',
            'reports' => [
                ['candidato3', 'dynamic-programming', 'Frog 2'],
                ['candidato3', 'dynamic-programming'],
                ['candidato4', 'dynamic-programming'],
                ['candidato5', 'dynamic-programming', 'Frog 2'],
            ],
        ],
        // Not a candidate: only 2 reporters.
        [
            'url' => 'https://cses.fi/problemset/task/1641',
            'reports' => [
                ['candidato1', 'two-pointers', 'Sum of Three Values'],
                ['candidato2', 'two-pointers'],
            ],
        ],
        // Not a candidate: 3 reporters, but only 1 has a verified email.
        [
            'url' => 'https://codeforces.com/problemset/problem/2/A',
            'reports' => [
                ['candidato5', 'hashmap-hashset', 'Winner'],
                ['sinverificar1', 'hashmap-hashset'],
                ['sinverificar2', 'hashmap-hashset'],
            ],
        ],
        // Not a candidate: 3 reporters, but the admin already rejected it.
        [
            'url' => 'https://codeforces.com/problemset/problem/545/C',
            'status' => ExternalProblem::REJECTED,
            'reports' => [
                ['candidato1', 'greedy'],
                ['candidato2', 'greedy'],
                ['candidato3', 'greedy'],
            ],
        ],
        // Never a candidate: named only by a title, so it is never grouped.
        [
            'url' => null,
            'reports' => [
                ['candidato1', 'backtracking', 'Ejercicio 3 del libro'],
                ['candidato2', 'backtracking', 'Ejercicio 3 del libro'],
                ['candidato3', 'backtracking', 'Ejercicio 3 del libro'],
            ],
        ],
    ];

    public function run(): void
    {
        $users = $this->demoUsers();
        $daysAgo = 0;

        foreach ($this->scenarios as $scenario) {
            $externalProblem = $this->externalProblem($scenario['url'], $scenario['status'] ?? ExternalProblem::PENDING);

            foreach ($scenario['reports'] as $entry) {
                $this->report(
                    $users[$entry[0]],
                    Pattern::query()->where('slug', $entry[1])->firstOrFail(),
                    $externalProblem,
                    $entry[2] ?? null,
                    $daysAgo++,
                );
            }
        }
    }

    /**
     * @return array<string, User>
     */
    private function demoUsers(): array
    {
        $accounts = [
            'candidato1' => true, 'candidato2' => true, 'candidato3' => true, 'candidato4' => true,
            'candidato5' => true, 'sinverificar1' => false, 'sinverificar2' => false,
        ];

        $users = [];
        foreach ($accounts as $username => $verified) {
            $users[$username] = User::updateOrCreate(
                ['email' => "{$username}@corex.test"],
                [
                    'name' => ucfirst($username).' Demo',
                    'username' => $username,
                    'role' => 'user',
                    'is_active' => true,
                    'password' => Hash::make('password'),
                    'email_verified_at' => $verified ? now() : null,
                ],
            );
        }

        return $users;
    }

    private function externalProblem(?string $url, string $status): ?ExternalProblem
    {
        $identity = $url === null ? null : ProblemIdentity::fromUrl($url);

        if ($identity === null) {
            return null;
        }

        // Only a new row gets the scenario's status: a rerun keeps what the admin reviewed while testing.
        return ExternalProblem::query()->firstOrCreate($identity->attributes(), [
            'status' => $status,
            'reviewed_at' => $status === ExternalProblem::PENDING ? null : now(),
        ]);
    }

    /**
     * Reports are written directly (no FSRS call): the inbox only reads who reported what, under which
     * pattern. Each one lands on its own past day so the inbox shows a date range.
     */
    private function report(User $user, Pattern $pattern, ?ExternalProblem $externalProblem, ?string $title, int $daysAgo): void
    {
        // user_id is not mass assignable (reports are always created for the token owner), hence forceFill.
        // problem_id stays out of the match: approving a candidate sets it on these reports.
        $attributes = [
            'user_id' => $user->id,
            'pattern_id' => $pattern->id,
            'external_problem_id' => $externalProblem?->id,
            'problem_title' => $title,
        ];

        if (Report::query()->where($attributes)->exists()) {
            return;
        }

        (new Report)->forceFill([
            ...$attributes,
            'problem_id' => $externalProblem?->problem_id,
            'result' => ['solved', 'easy_solved', 'hinted', 'failed'][$daysAgo % 4],
            'created_at' => now()->subDays($daysAgo)->setTime(18, 30),
        ])->save();
    }
}
