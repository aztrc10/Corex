import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse } from 'types/api'
import type {
  CandidateApprovalPayload,
  Problem,
  ProblemCandidate,
} from '@/features/admin/types/admin'

export const list = (page = 1) =>
  apiClient.get<ApiPaginatedResponse<ProblemCandidate>>('/admin/problem-candidates', {
    params: { page },
  })

/** Adds the candidate to the catalog; every report filed on it moves to the new problem. */
export const approve = (candidate: number, payload: CandidateApprovalPayload) =>
  apiClient.post<ApiResourceResponse<Problem>>(
    `/admin/problem-candidates/${candidate}/approve`,
    payload,
  )

export const reject = (candidate: number) =>
  apiClient.post<ApiResourceResponse<null>>(`/admin/problem-candidates/${candidate}/reject`)
