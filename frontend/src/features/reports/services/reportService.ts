import { apiClient } from '@/shared/services/apiClient'
import type { ApiPaginatedResponse, ApiResourceResponse, Id } from 'types/api'
import type { PatternState, ReportResult } from 'types/memory'
import type { ReportItem, ReportOrder, ReportPayload } from '@/features/reports/types/reports'
import { segment } from '@/shared/utils/path'

export interface ReportListParams {
  from?: string
  to?: string
  pattern_id?: number
  result?: ReportResult
  order?: ReportOrder
  page?: number
}

export const list = (params: ReportListParams = {}) =>
  apiClient.get<ApiPaginatedResponse<ReportItem>>('/user/reports', { params })

export const show = (report: Id) =>
  apiClient.get<ApiResourceResponse<ReportItem>>(`/user/reports/${segment(report)}`)

export const create = (payload: ReportPayload) =>
  apiClient.post<ApiResourceResponse<PatternState>>('/user/reports', payload)
