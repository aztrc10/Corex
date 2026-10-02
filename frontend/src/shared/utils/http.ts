type ValidationErrors = Record<string, string[]>

type NormalizedApiError = {
  status: number | null
  type: string | null
  title: string
  detail: string
  fields: ValidationErrors
  requestId: string | null
  /** Seconds a 429 asks to wait before retrying (`retry_after`). */
  retryAfter: number | null
}

// Minimal shape of an axios-style error, enough to normalise API failures.
interface ApiErrorLike {
  message?: string
  response?: {
    status?: number
    headers?: Record<string, string>
    data?: {
      type?: string
      message?: string
      title?: string
      error?: string
      detail?: string
      request_id?: string
      errors?: ValidationErrors
      retry_after?: number
    }
  }
}

function firstFieldError(errors: ValidationErrors | undefined | null): string {
  if (!errors || typeof errors !== 'object') {
    return ''
  }

  for (const value of Object.values(errors)) {
    if (Array.isArray(value) && value[0]) {
      return value[0]
    }
  }

  return ''
}

export function normalizeApiError(
  error: unknown,
  fallback = 'Ocurrió un error inesperado.',
): NormalizedApiError {
  const err = (error ?? {}) as ApiErrorLike
  const data = err.response?.data ?? {}
  const fields = data.errors ?? {}
  const requestId = err.response?.headers?.['x-request-id'] ?? data.request_id ?? null

  return {
    status: err.response?.status ?? null,
    type: data.type ?? null,
    title: data.title || data.message || data.error || fallback,
    detail: data.detail || data.message || firstFieldError(fields) || err.message || fallback,
    fields,
    requestId,
    retryAfter: typeof data.retry_after === 'number' ? data.retry_after : null,
  }
}

export function extractApiError(error: unknown, fallback = 'Ocurrió un error inesperado.'): string {
  return normalizeApiError(error, fallback).detail
}

export function extractValidationErrors(error: unknown): ValidationErrors {
  return normalizeApiError(error).fields
}

/**
 * True when the API refused the session itself: an invalid/expired token (401)
 * or a deactivated or unverified account (403 `account-inactive` / `email-not-verified`). Other failures — network,
 * 5xx, 429, a plain 403 — leave the session untouched.
 */
export function isSessionRejected(error: unknown): boolean {
  const { status, type } = normalizeApiError(error)

  const rejectedTypes = ['/account-inactive', '/email-not-verified']

  return status === 401 || (status === 403 && rejectedTypes.some((suffix) => type?.endsWith(suffix)))
}
