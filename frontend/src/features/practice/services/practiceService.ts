import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import type { User } from '@/features/auth/services/authService'
import type { PracticeProfile } from 'types/practice'

/** Replaces the whole practice profile; answers with the refreshed user. */
export const save = (profile: PracticeProfile) =>
  apiClient.put<ApiResourceResponse<User>>('/user/practice', profile)
