import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'
import { segment } from '@/shared/utils/path'
import type { PracticeProfile } from 'types/practice'

export interface User {
  id: number
  name: string
  username: string | null
  email: string
  role: UserRole
  /** False until the welcome tour is finished or skipped; it only ever runs while this is false. */
  has_completed_onboarding: boolean
  /** Null until the user answers the practice setup; it scopes what they see and what is suggested. */
  practice: PracticeProfile | null
  last_login_at: string | null
  created_at: string
}

export type UserRole = 'admin' | 'user'

export interface RegisterPayload {
  name: string
  username: string
  email: string
  password: string
  password_confirmation: string
}

export interface LoginPayload {
  email: string
  password: string
  remember?: boolean
}

/** login envelope: user in `data`, token in `meta.token`. */
export type AuthResponse = ApiResourceResponse<User>

/** Envelope of the email-driven auth endpoints: only a human message, never account data. */
export interface MessageResponse {
  message: string
  data: null
  meta: Record<string, never>
}

/** Query the SPA receives in the emailed verification link, forwarded as-is to the API. */
export interface VerifyEmailParams {
  id: string
  hash: string
  expires: string
  signature: string
}

export interface ResetPasswordPayload {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export interface UpdatePasswordPayload {
  current_password: string
  password: string
  password_confirmation: string
}

/** Always answers the same (202) and never signs in: the account is confirmed by email first. */
export const register = (payload: RegisterPayload) =>
  apiClient.post<MessageResponse>('/auth/register', payload)

export const login = (payload: LoginPayload) => apiClient.post<AuthResponse>('/auth/login', payload)

export const logout = () => apiClient.post('/auth/logout')

export const me = () => apiClient.get<ApiResourceResponse<User>>('/auth/me')

export const verifyEmail = ({ id, hash, expires, signature }: VerifyEmailParams) =>
  apiClient.get<MessageResponse>(`/auth/email/verify/${segment(id)}/${segment(hash)}`, {
    params: { expires, signature },
  })

export const resendVerification = (email: string) =>
  apiClient.post<MessageResponse>('/auth/email/verification-notification', { email })

export const forgotPassword = (email: string) =>
  apiClient.post<MessageResponse>('/auth/forgot-password', { email })

export const resetPassword = (payload: ResetPasswordPayload) =>
  apiClient.post<MessageResponse>('/auth/reset-password', payload)

export const updatePassword = (payload: UpdatePasswordPayload) =>
  apiClient.put<MessageResponse>('/auth/password', payload)
