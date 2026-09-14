import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { AdminOverview, UserOverview } from '@/features/Dashboard/types/dashboard'

export const dashboardService = {
  getAdminOverview() {
    return apiClient.get<ApiResourceResponse<AdminOverview>>('/admin/overview')
  },
  getUserOverview() {
    return apiClient.get<ApiResourceResponse<UserOverview>>('/user/overview')
  },
}
