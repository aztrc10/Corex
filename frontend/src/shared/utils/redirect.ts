/**
 * Return `value` only when it is a safe internal path — a single leading slash,
 * never protocol-relative (`//host`) or backslash-tricked (`/\host`). Anything
 * else (absolute URL, non-string, missing) yields null. Guards against open
 * redirects when honoring a `?redirect=` target.
 */
export function safeInternalRedirect(value: unknown): string | null {
  if (typeof value !== 'string') return null
  if (!value.startsWith('/')) return null
  if (value.startsWith('//') || value.startsWith('/\\')) return null
  return value
}
