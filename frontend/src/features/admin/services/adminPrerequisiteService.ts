import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { Pattern, PrerequisitePayload } from '@/features/admin/types/admin'
import { segment } from '@/shared/utils/path'

export const list = (pattern: Id) =>
  apiClient.get<ApiPaginatedResponse<Pattern>>(`/admin/patterns/${segment(pattern)}/prerequisites`)

export const create = (pattern: Id, payload: PrerequisitePayload) =>
  apiClient.post<ApiResourceResponse<Pattern>>(`/admin/patterns/${segment(pattern)}/prerequisites`, payload)

/** Swaps one prerequisite for another pattern. */
export const update = (pattern: Id, prerequisite: Id, payload: PrerequisitePayload) =>
  apiClient.patch<ApiResourceResponse<Pattern>>(
    `/admin/patterns/${segment(pattern)}/prerequisites/${segment(prerequisite)}`,
    payload,
  )

export const remove = (pattern: Id, prerequisite: Id) =>
  apiClient.delete<ApiResourceResponse<null>>(
    `/admin/patterns/${segment(pattern)}/prerequisites/${segment(prerequisite)}`,
  )
