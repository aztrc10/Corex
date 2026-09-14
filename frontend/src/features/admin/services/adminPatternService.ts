import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { Pattern, PatternPayload, Tier } from '@/features/admin/types/admin'

export interface PatternListParams {
  pattern_name?: string
  tier?: Tier
  page?: number
  per_page?: number
}

export const list = (params: PatternListParams = {}) =>
  apiClient.get<ApiPaginatedResponse<Pattern>>('/admin/patterns', { params })

export const show = (idOrSlug: Id) =>
  apiClient.get<ApiResourceResponse<Pattern>>(`/admin/patterns/${idOrSlug}`)

export const create = (payload: PatternPayload) =>
  apiClient.post<ApiResourceResponse<Pattern>>('/admin/patterns', payload)

/** Partial PATCH: only the fields the user actually changed are sent. */
export const update = (idOrSlug: Id, payload: PatternPayload) =>
  apiClient.patch<ApiResourceResponse<Pattern>>(`/admin/patterns/${idOrSlug}`, payload)

export const remove = (idOrSlug: Id) =>
  apiClient.delete<ApiResourceResponse<null>>(`/admin/patterns/${idOrSlug}`)
