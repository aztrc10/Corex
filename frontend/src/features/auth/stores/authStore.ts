import { defineStore } from 'pinia';

import {
  authTokenStorage,
  onboardingSessionStorage,
  sessionNoticeStorage,
} from '@/shared/services/storage';
import { resetUserStores } from '@/shared/services/storeRegistry';
import { extractApiError, isSessionRejected, normalizeApiError } from '@/shared/utils/http';
import * as authService from '@/features/auth/services/authService';
import type {
  LoginPayload,
  RegisterPayload,
  ResetPasswordPayload,
  UpdatePasswordPayload,
  User,
  VerifyEmailParams,
} from '@/features/auth/services/authService';

// Used when a login 429 arrives without `retry_after`; matches the API's own default.
const DEFAULT_RETRY_SECONDS = 60;

interface AuthState {
  user: User | null;
  token: string | null;
  loading: boolean;
  error: string;
  /** When a rate-limited login may be retried (epoch ms; 0 = no wait). Kept here so leaving the form keeps the wait. */
  loginRetryAt: number;
  accessNotice: string;
  mailLoading: boolean;
  mailError: string;
  resetLoading: boolean;
  resetError: string;
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    user: null,
    token: authTokenStorage.get(),
    loading: false,
    error: '',
    loginRetryAt: 0,
    accessNotice: '',
    mailLoading: false,
    mailError: '',
    resetLoading: false,
    resetError: '',
  }),
  getters: {
    isAuthenticated: (s): boolean => Boolean(s.token && s.user),
  },
  actions: {
    setSession(token: string, user: User) {
      // A different account must never inherit the previous one's cached data.
      if (this.user && this.user.id !== user.id) resetUserStores();
      this.token = token;
      this.user = user;
      this.accessNotice = '';
      authTokenStorage.set(token);
    },
    clearSession() {
      this.token = null;
      this.user = null;
      this.accessNotice = '';
      authTokenStorage.clear();
      onboardingSessionStorage.clear();
      resetUserStores();
    },
    clearError() {
      this.error = '';
      this.mailError = '';
      this.resetError = '';
    },
    setAccessNotice(message: string) {
      this.accessNotice = message;
    },
    clearAccessNotice() {
      this.accessNotice = '';
    },
    // Why the previous session ended, in the API's own words (read once).
    takeSessionNotice(): string {
      return sessionNoticeStorage.take() ?? '';
    },
    async register(payload: RegisterPayload) {
      this.loading = true;
      this.error = '';
      try {
        // No session yet: the account must confirm its email before it can sign in.
        const { data } = await authService.register(payload);
        return data;
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo crear la cuenta.');
        throw error; // re-thrown so the form can render per-field errors
      } finally {
        this.loading = false;
      }
    },
    async login(payload: LoginPayload) {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await authService.login(payload);
        this.setSession(data.meta?.token as string, data.data as User);
        return data;
      } catch (error) {
        const { status, retryAfter } = normalizeApiError(error);
        if (status === 429) {
          this.loginRetryAt = Date.now() + (retryAfter ?? DEFAULT_RETRY_SECONDS) * 1000;
        }
        this.error = extractApiError(error, 'No se pudo iniciar sesión.');
        throw error; // re-thrown so the form can render per-field errors
      } finally {
        this.loading = false;
      }
    },
    // Rehydrate on boot: resolve the user if a token exists. Only a session the API
    // rejected clears the token; a transient failure (network, 5xx, 429) keeps it so a
    // reload can restore the session without signing in again.
    async bootstrap() {
      if (!this.token) return;
      try {
        const { data } = await authService.me();
        this.user = (data.data ?? null) as User | null;
        if (!this.user) this.clearSession();
      } catch (error) {
        if (isSessionRejected(error)) this.clearSession();
      }
    },
    // Email-driven flows: each resolves to the API's human message and never touches the session,
    // except updatePassword, which keeps the current one (the API signs out the others).
    async verifyEmail(params: VerifyEmailParams): Promise<string> {
      const { data } = await authService.verifyEmail(params);
      return data.message;
    },
    async resendVerification(email: string): Promise<string> {
      this.mailLoading = true;
      this.mailError = '';
      try {
        const { data } = await authService.resendVerification(email);
        return data.message;
      } catch (error) {
        this.mailError = extractApiError(error, 'No pudimos solicitar otro enlace.');
        throw error;
      } finally {
        this.mailLoading = false;
      }
    },
    async forgotPassword(email: string): Promise<string> {
      this.mailLoading = true;
      this.mailError = '';
      try {
        const { data } = await authService.forgotPassword(email);
        return data.message;
      } catch (error) {
        this.mailError = extractApiError(error, 'No pudimos solicitar el enlace.');
        throw error;
      } finally {
        this.mailLoading = false;
      }
    },
    async resetPassword(payload: ResetPasswordPayload): Promise<string> {
      this.resetLoading = true;
      this.resetError = '';
      try {
        const { data } = await authService.resetPassword(payload);
        return data.message;
      } catch (error) {
        this.resetError = extractApiError(error, 'No pudimos restablecer tu contraseña.');
        throw error;
      } finally {
        this.resetLoading = false;
      }
    },
    async updatePassword(payload: UpdatePasswordPayload): Promise<string> {
      const { data } = await authService.updatePassword(payload);
      return data.message;
    },
    async logout() {
      try {
        await authService.logout();
      } catch {
        // Ignore: the local session is cleared regardless of the API outcome.
      } finally {
        this.clearSession();
      }
    },
  },
});
