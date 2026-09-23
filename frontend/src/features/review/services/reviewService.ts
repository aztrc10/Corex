import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { ReviewQueue } from '@/features/review/types/review'

export const get = () => apiClient.get<ApiResourceResponse<ReviewQueue>>('/user/review-queue')
