<?php

namespace App\Services\Catalog;

use InvalidArgumentException;

/**
 * Which problem a link points to, independent of how the link was written: `/contest/1850/problem/A` and
 * `/problemset/problem/1850/A?locale=es` are both `codeforces:1850A`. Only this pair is stored; links are
 * rebuilt from it, so no user-supplied URL is ever rendered.
 */
final readonly class ProblemIdentity
{
    public function __construct(
        public ProblemPlatform $platform,
        public string $externalId,
    ) {
        if ($platform === ProblemPlatform::Other) {
            throw new InvalidArgumentException('Only a recognized judge identifies a problem.');
        }
    }

    /**
     * Only http(s) links whose host is exactly one of a platform's hosts are recognized: no credentials, no
     * custom port, and no look-alike domains (`codeforces.com.evil.io`, `codeforces.com@evil.io`). A link
     * pasted without a scheme is read as https.
     */
    public static function fromUrl(string $url): ?self
    {
        $url = trim($url);
        $parts = parse_url(preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) ? $url : "https://{$url}");

        if (
            $parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['port'])
        ) {
            return null;
        }

        $platform = ProblemPlatform::forHost(strtolower($parts['host'] ?? ''));
        $externalId = $platform?->externalIdFromPath($parts['path'] ?? '/');

        return $platform === null || $externalId === null ? null : new self($platform, $externalId);
    }

    public function url(): string
    {
        return $this->platform->url($this->externalId);
    }

    public function label(): string
    {
        return $this->platform->problemLabel($this->externalId);
    }

    /**
     * @return array{platform: string, external_id: string}
     */
    public function attributes(): array
    {
        return ['platform' => $this->platform->value, 'external_id' => $this->externalId];
    }
}
