const SCHEME = /^https?:\/\//i
const HTTPS_PREFIX = /^https:\/\//i

/**
 * Value shown in the form field, which renders a literal `https://` affix:
 * the default scheme is stripped, an explicit `http://` is kept visible.
 */
export function toDisplayUrl(url: string | null | undefined): string {
  if (!url) return ''

  return url.replace(HTTPS_PREFIX, '')
}

/**
 * Value sent to the API. The backend validates `url`, so a scheme is required:
 * anything without one is assumed to be https.
 */
export function toApiUrl(displayValue: string): string | null {
  const value = displayValue.trim()
  if (!value) return null

  return SCHEME.test(value) ? value : `https://${value}`
}
