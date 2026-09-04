export type ApiResourceResponse<T> = {
  message?: string
  data?: T
  meta?: Record<string, unknown>
  links?: Record<string, unknown>
}

export type ApiPaginatedResponse<T> = {
  message?: string
  data?: T[]
  meta?: Record<string, unknown>
  links?: Record<string, unknown>
}

export type ValidationErrors = Record<string, string[]>

export type Id = number | string
