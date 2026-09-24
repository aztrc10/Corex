import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { User } from '@/features/auth/services/authService'

/** Finishing and skipping are the same state change, so both land here. Idempotent. */
export const complete = () => apiClient.post<ApiResourceResponse<User>>('/user/onboarding/complete')
