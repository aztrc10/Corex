export type ApiResourceResponse<T> = {
  message?: string
  data?: T
  meta?: Record<string, any>
  links?: Record<string, any>
}

export type ApiPaginatedResponse<T> = {
  message?: string
  data?: T[]
  meta?: Record<string, any>
  links?: Record<string, any>
}

export type ValidationErrors = Record<string, string[]>

export type Id = number | string
