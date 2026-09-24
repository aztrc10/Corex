import { apiClient } from '@/shared/services/apiClient'
import type { ApiResourceResponse } from 'types/api'

export interface User {
  id: number
  name: string
  username: string | null
  email: string
  role: UserRole
  /** False until the welcome tour is finished or skipped; it only ever runs while this is false. */
  has_completed_onboarding: boolean
  last_login_at: string | null
  created_at: string
}

export type UserRole = 'admin' | 'user'

export interface RegisterPayload {
  name: string
  username?: string
  email: string
  password: string
  password_confirmation: string
}

export interface LoginPayload {
  email: string
  password: string
  remember?: boolean
}

/** register/login envelope: user in `data`, token in `meta.token`. */
export type AuthResponse = ApiResourceResponse<User>

export const register = (payload: RegisterPayload) =>
  apiClient.post<AuthResponse>('/auth/register', payload)

export const login = (payload: LoginPayload) => apiClient.post<AuthResponse>('/auth/login', payload)

export const logout = () => apiClient.post('/auth/logout')

export const me = () => apiClient.get<ApiResourceResponse<User>>('/auth/me')
