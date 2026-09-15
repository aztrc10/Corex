import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { Pattern, PrerequisitePayload } from '@/features/admin/types/admin'

export const list = (pattern: Id) =>
  apiClient.get<ApiPaginatedResponse<Pattern>>(`/admin/patterns/${pattern}/prerequisites`)

export const create = (pattern: Id, payload: PrerequisitePayload) =>
  apiClient.post<ApiResourceResponse<Pattern>>(`/admin/patterns/${pattern}/prerequisites`, payload)

/** Swaps one prerequisite for another pattern. */
export const update = (pattern: Id, prerequisite: Id, payload: PrerequisitePayload) =>
  apiClient.patch<ApiResourceResponse<Pattern>>(
    `/admin/patterns/${pattern}/prerequisites/${prerequisite}`,
    payload,
  )

export const remove = (pattern: Id, prerequisite: Id) =>
  apiClient.delete<ApiResourceResponse<null>>(
    `/admin/patterns/${pattern}/prerequisites/${prerequisite}`,
  )
