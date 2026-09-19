import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { Schedule } from '@/features/schedule/types/schedule'

export const get = () => apiClient.get<ApiResourceResponse<Schedule>>('/user/schedule')
