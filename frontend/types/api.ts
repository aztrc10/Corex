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

/** Laravel paginator meta, as sent next to every paginated collection. */
export type PaginationMeta = {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}
