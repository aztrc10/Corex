import { defineStore } from 'pinia'

import { authTokenStorage } from '@/shared/services/storage'
import { extractApiError } from '@/shared/utils/http'
import * as authService from '@/features/auth/services/authService'
import type { LoginPayload, RegisterPayload, User } from '@/features/auth/services/authService'

interface AuthState {
  user: User | null
  token: string | null
  loading: boolean
  error: string
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    user: null,
    token: authTokenStorage.get(),
    loading: false,
    error: '',
  }),
  getters: {
    isAuthenticated: (s): boolean => Boolean(s.token && s.user),
  },
  actions: {
    setSession(token: string, user: User) {
      this.token = token
      this.user = user
      authTokenStorage.set(token)
    },
    clearSession() {
      this.token = null
      this.user = null
      authTokenStorage.clear()
    },
    clearError() {
      this.error = ''
    },
    async register(payload: RegisterPayload) {
      this.loading = true
      this.error = ''
      try {
        const { data } = await authService.register(payload)
        this.setSession(data.meta?.token as string, data.data as User)
        return data
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo crear la cuenta.')
        throw error // re-thrown so the form can render per-field errors
      } finally {
        this.loading = false
      }
    },
    async login(payload: LoginPayload) {
      this.loading = true
      this.error = ''
      try {
        const { data } = await authService.login(payload)
        this.setSession(data.meta?.token as string, data.data as User)
        return data
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo iniciar sesión.')
        throw error // re-thrown so the form can render per-field errors
      } finally {
        this.loading = false
      }
    },
    // Rehydrate on boot: resolve the user if a token exists, clear it on failure.
    async bootstrap() {
      if (!this.token) return
      try {
        const { data } = await authService.me()
        this.user = (data.data ?? null) as User | null
        if (!this.user) this.clearSession()
      } catch {
        this.clearSession()
      }
    },
    async logout() {
      try {
        await authService.logout()
      } catch {
        // Ignore: the local session is cleared regardless of the API outcome.
      } finally {
        this.clearSession()
      }
    },
  },
})
