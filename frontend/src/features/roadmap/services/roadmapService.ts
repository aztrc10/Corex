import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { Roadmap } from '@/features/roadmap/types/roadmap'

export const get = () => apiClient.get<ApiResourceResponse<Roadmap>>('/user/roadmap')
