<?php

namespace App\Services\Catalog;

use LogicException;

/**
 * Where a problem lives. The recognized judges know their exact hosts, how a problem path maps to a stable
 * external id, and how to rebuild the canonical link from that id. `Other` is a catalog problem linked to any
 * other site: it has no id and no rebuilt link, so only the admin can create one.
 */
enum ProblemPlatform: string
{
    case LeetCode = 'leetcode';
    case Codeforces = 'codeforces';
    case AtCoder = 'atcoder';
    case Cses = 'cses';
    case Other = 'other';

    /**
     * @return list<string>
     */
    private function hosts(): array
    {
        return match ($this) {
            self::LeetCode => ['leetcode.com', 'www.leetcode.com'],
            self::Codeforces => ['codeforces.com', 'www.codeforces.com', 'm1.codeforces.com', 'm2.codeforces.com', 'm3.codeforces.com'],
            self::AtCoder => ['atcoder.jp'],
            self::Cses => ['cses.fi'],
            self::Other => [],
        };
    }

    /**
     * The external id of the problem a path points to, or null when the path is not a problem of this judge.
     */
    public function externalIdFromPath(string $path): ?string
    {
        return match ($this) {
            self::LeetCode => preg_match('#^/problems/([a-z0-9]+(?:-[a-z0-9]+)*)(?:/.*)?$#', strtolower($path), $match)
                ? $match[1]
                : null,
            self::Codeforces => preg_match('#^/(?:problemset/problem|contest)/([1-9]\d{0,5})/(?:problem/)?([a-z]\d?)/?$#i', $path, $match)
                ? $match[1].strtoupper($match[2])
                : null,
            self::AtCoder => preg_match('#^/contests/([a-z0-9_-]{1,40})/tasks/([a-z0-9_]{1,40})/?$#', strtolower($path), $match)
                ? $match[1].'/'.$match[2]
                : null,
            self::Cses => preg_match('#^/problemset/task/([1-9]\d{0,5})/?$#', $path, $match)
                ? $match[1]
                : null,
            self::Other => null,
        };
    }

    /**
     * The canonical link, rebuilt from the id alone: whatever the user pasted is never echoed back.
     */
    public function url(string $externalId): string
    {
        return match ($this) {
            self::LeetCode => "https://leetcode.com/problems/{$externalId}/",
            self::Codeforces => 'https://codeforces.com/problemset/problem/'.preg_replace('/^(\d+)/', '$1/', $externalId),
            self::AtCoder => 'https://atcoder.jp/contests/'.str_replace('/', '/tasks/', $externalId),
            self::Cses => "https://cses.fi/problemset/task/{$externalId}",
            self::Other => throw new LogicException('A problem on another site has no canonical link.'),
        };
    }

    /**
     * A readable name for a problem nobody has titled yet: LeetCode slugs read as titles, the numeric judges
     * as "<judge> <id>".
     */
    public function problemLabel(string $externalId): string
    {
        return match ($this) {
            self::LeetCode => ucwords(str_replace('-', ' ', $externalId)),
            self::Codeforces => "Codeforces {$externalId}",
            self::AtCoder => 'AtCoder '.substr($externalId, (int) strpos($externalId, '/') + 1),
            self::Cses => "CSES {$externalId}",
            self::Other => throw new LogicException('A problem on another site has no external id.'),
        };
    }

    /**
     * Whether the judge rates its problems on a numeric scale: Codeforces officially, AtCoder through the
     * AtCoder Problems estimates. A user may give their own rating only on these.
     */
    public function hasRatingScale(): bool
    {
        return $this === self::Codeforces || $this === self::AtCoder;
    }

    public static function forHost(string $host): ?self
    {
        foreach (self::cases() as $platform) {
            if (in_array($host, $platform->hosts(), true)) {
                return $platform;
            }
        }

        return null;
    }
}
