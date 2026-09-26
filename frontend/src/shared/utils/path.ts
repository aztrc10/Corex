/**
 * Encodes one URL path segment. Route params arrive decoded (vue-router turns `%2F` into `/`),
 * so an id or slug must be re-encoded before it goes into a request path, or `../` could
 * steer the request to another endpoint.
 */
export function segment(value: string | number): string {
  return encodeURIComponent(String(value))
}
