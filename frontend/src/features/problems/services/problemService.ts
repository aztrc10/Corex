import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { PatternSummary, ProblemDifficulty, ProblemPlatform } from 'types/memory'
import type { CatalogProblem, ProblemLookup } from '@/features/problems/types/problems'
import { segment } from '@/shared/utils/path'

export interface ProblemListParams {
  problem_name?: string
  difficulty?: ProblemDifficulty
  platform?: ProblemPlatform
  /** Pattern id or slug. */
  pattern?: string
  page?: number
}

export const list = (params: ProblemListParams = {}) =>
  apiClient.get<ApiPaginatedResponse<CatalogProblem>>('/user/problems', { params })

/** `problem` is the id or the slug. */
export const show = (problem: Id) =>
  apiClient.get<ApiResourceResponse<CatalogProblem>>(`/user/problems/${segment(problem)}`)

/** What a judge link points to; 422 when the link is not from a recognized judge. */
export const lookup = (url: string) =>
  apiClient.get<ApiResourceResponse<ProblemLookup>>('/user/problems/lookup', { params: { url } })

/** Every pattern at once, for the filters: the catalog stays well under the API's page limit of 100. */
export const listPatterns = () =>
  apiClient.get<ApiPaginatedResponse<PatternSummary>>('/user/patterns', {
    params: { per_page: 100 },
  })
