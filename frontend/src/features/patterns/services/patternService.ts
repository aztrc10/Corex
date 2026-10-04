import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type {
  PatternAttempt,
  PatternCatalogItem,
  PatternDetail,
  PatternOrder,
  PatternProgress,
  PatternReviewFilter,
} from '@/features/patterns/types/patterns'
import { segment } from '@/shared/utils/path'

export interface PatternListParams {
  pattern_name?: string
  tier?: 1 | 2 | 3 | 4
  review?: PatternReviewFilter
  order?: PatternOrder
  page?: number
}

export const list = (params: PatternListParams = {}) =>
  apiClient.get<ApiPaginatedResponse<PatternCatalogItem>>('/user/patterns', { params })

/** `pattern` is the id or the slug. */
export const show = (pattern: Id) =>
  apiClient.get<ApiResourceResponse<PatternDetail>>(`/user/patterns/${segment(pattern)}`)

export const progress = (pattern: Id) =>
  apiClient.get<ApiResourceResponse<PatternProgress>>(`/user/patterns/${segment(pattern)}/progress`)

/** Latest attempts first. */
export const listAttempts = (patternId: number) =>
  apiClient.get<ApiPaginatedResponse<PatternAttempt>>('/user/reports', {
    params: { pattern_id: patternId },
  })
