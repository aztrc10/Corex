import { defineStore } from 'pinia'

import { authTokenStorage, sessionNoticeStorage } from '@/shared/services/storage'
import { extractApiError, isSessionRejected } from '@/shared/utils/http'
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
    // Why the previous session ended, in the API's own words (read once).
    takeSessionNotice(): string {
      return sessionNoticeStorage.take() ?? ''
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
    // Rehydrate on boot: resolve the user if a token exists. Only a session the API
    // rejected clears the token; a transient failure (network, 5xx, 429) keeps it so a
    // reload can restore the session without signing in again.
    async bootstrap() {
      if (!this.token) return
      try {
        const { data } = await authService.me()
        this.user = (data.data ?? null) as User | null
        if (!this.user) this.clearSession()
      } catch (error) {
        if (isSessionRejected(error)) this.clearSession()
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
