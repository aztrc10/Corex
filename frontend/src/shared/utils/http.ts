type ValidationErrors = Record<string, string[]>

type NormalizedApiError = {
  status: number | null
  title: string
  detail: string
  fields: ValidationErrors
  requestId: string | null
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

export function normalizeApiError(error: any, fallback = 'Ocurrió un error inesperado.'): NormalizedApiError {
  const data = error?.response?.data || {}
  const fields = (data.errors || {}) as ValidationErrors
  const requestId = error?.response?.headers?.['x-request-id'] || data.request_id || null

  return {
    status: error?.response?.status ?? null,
    title: data.title || data.message || data.error || fallback,
    detail: data.detail || data.message || firstFieldError(fields) || error?.message || fallback,
    fields,
    requestId,
  }
}

export function extractApiError(error: any, fallback = 'Ocurrió un error inesperado.'): string {
  return normalizeApiError(error, fallback).detail
}

export function extractValidationErrors(error: any): ValidationErrors {
  return normalizeApiError(error).fields
}
