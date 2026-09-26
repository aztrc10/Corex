import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { Difficulty, Problem, ProblemPayload } from '@/features/admin/types/admin'
import { segment } from '@/shared/utils/path'

export interface ProblemListParams {
  problem_name?: string
  difficulty?: Difficulty
  /** Pattern id or slug; the catalog is flat and the pattern is just a filter. */
  pattern?: Id
  page?: number
}

export const list = (params: ProblemListParams = {}) =>
  apiClient.get<ApiPaginatedResponse<Problem>>('/admin/problems', { params })

export const create = (payload: ProblemPayload) =>
  apiClient.post<ApiResourceResponse<Problem>>('/admin/problems', payload)

export const update = (problem: Id, payload: ProblemPayload) =>
  apiClient.patch<ApiResourceResponse<Problem>>(`/admin/problems/${segment(problem)}`, payload)

export const remove = (problem: Id) =>
  apiClient.delete<ApiResourceResponse<null>>(`/admin/problems/${segment(problem)}`)
