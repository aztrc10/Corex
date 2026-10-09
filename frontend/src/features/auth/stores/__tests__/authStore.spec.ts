import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { authTokenStorage, sessionNoticeStorage } from '@/shared/services/storage'
import * as authService from '@/features/auth/services/authService'

vi.mock('@/features/auth/services/authService')

const user = {
  id: 1,
  name: 'Jane',
  username: null,
  email: 'jane@example.com',
  role: 'user' as const,
  has_completed_onboarding: true,
  practice: null,
  last_login_at: null,
  created_at: '2026-01-01T00:00:00Z',
}

// axios-shaped success: session token lives under meta.token, user under data.
const sessionResponse = { data: { message: 'ok', data: user, meta: { token: '1|token' } } }

function axiosError(status: number, type?: string) {
  return { response: { status, data: { type, detail: 'nope' } } }
}

beforeEach(() => {
  localStorage.clear()
  setActivePinia(createPinia())
  vi.resetAllMocks()
})

describe('authStore — session on success', () => {
  it('login stores the token and marks the session authenticated', async () => {
    vi.mocked(authService.login).mockResolvedValue(sessionResponse as never)
    const store = useAuthStore()

    await store.login({ email: user.email, password: 'x' })

    expect(store.user).toEqual(user)
    expect(store.isAuthenticated).toBe(true)
    expect(authTokenStorage.get()).toBe('1|token')
    expect(store.loading).toBe(false)
  })

  it('register never signs in: the account must confirm its email first', async () => {
    const accepted = { message: 'Te enviamos un correo para confirmar tu cuenta.', data: null, meta: {} }
    vi.mocked(authService.register).mockResolvedValue({ data: accepted } as never)
    const store = useAuthStore()

    const result = await store.register({
      name: 'Jane',
      username: 'jane',
      email: user.email,
      password: 'password123',
      password_confirmation: 'password123',
    })

    expect(result.message).toBe(accepted.message)
    expect(authTokenStorage.get()).toBeNull()
    expect(store.isAuthenticated).toBe(false)
  })
})

describe('authStore — failures never leak a session', () => {
  it('login failure sets an error, stores no token and rethrows', async () => {
    vi.mocked(authService.login).mockRejectedValue(axiosError(401))
    const store = useAuthStore()

    await expect(store.login({ email: user.email, password: 'bad' })).rejects.toBeTruthy()

    expect(store.user).toBeNull()
    expect(store.isAuthenticated).toBe(false)
    expect(authTokenStorage.get()).toBeNull()
    expect(store.error).toBeTruthy()
    expect(store.loading).toBe(false)
  })

  it('register validation failure stores no token', async () => {
    vi.mocked(authService.register).mockRejectedValue(axiosError(422))
    const store = useAuthStore()

    await expect(
      store.register({
        name: '',
        username: 'jane',
        email: 'dupe@example.com',
        password: 'password123',
        password_confirmation: 'password123',
      }),
    ).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBeNull()
    expect(store.isAuthenticated).toBe(false)
  })
})

describe('authStore — logout & bootstrap', () => {
  it('logout clears the session even when the API call fails', async () => {
    authTokenStorage.set('1|token')
    const store = useAuthStore()
    store.user = user
    vi.mocked(authService.logout).mockRejectedValue(axiosError(500))

    await store.logout()

    expect(store.user).toBeNull()
    expect(authTokenStorage.get()).toBeNull()
    expect(store.isAuthenticated).toBe(false)
  })

  it('bootstrap hydrates the user from /me when a token exists', async () => {
    authTokenStorage.set('1|token')
    vi.mocked(authService.me).mockResolvedValue({ data: { data: user } } as never)
    const store = useAuthStore()

    await store.bootstrap()

    expect(store.user).toEqual(user)
    expect(authService.me).toHaveBeenCalledOnce()
  })

  it('bootstrap clears a stale token when /me answers 401', async () => {
    authTokenStorage.set('1|stale')
    vi.mocked(authService.me).mockRejectedValue(axiosError(401))
    const store = useAuthStore()

    await store.bootstrap()

    expect(store.user).toBeNull()
    expect(authTokenStorage.get()).toBeNull()
  })

  it('bootstrap clears the token of a deactivated account', async () => {
    authTokenStorage.set('1|token')
    vi.mocked(authService.me).mockRejectedValue(
      axiosError(403, 'https://corex.app/problems/account-inactive'),
    )
    const store = useAuthStore()

    await store.bootstrap()

    expect(authTokenStorage.get()).toBeNull()
  })

  it('bootstrap clears the token of an account whose email is not confirmed', async () => {
    authTokenStorage.set('1|token')
    vi.mocked(authService.me).mockRejectedValue(
      axiosError(403, 'https://corex.app/problems/email-not-verified'),
    )
    const store = useAuthStore()

    await store.bootstrap()

    expect(authTokenStorage.get()).toBeNull()
  })

  it.each([
    ['a network error', { message: 'Network Error' }],
    ['a server error', axiosError(500)],
    ['a rate limit', axiosError(429, 'https://corex.app/problems/rate-limit-exceeded')],
  ])('bootstrap keeps the token after %s so a reload can restore the session', async (_, error) => {
    authTokenStorage.set('1|token')
    vi.mocked(authService.me).mockRejectedValue(error)
    const store = useAuthStore()

    await store.bootstrap()

    expect(store.user).toBeNull()
    expect(authTokenStorage.get()).toBe('1|token')
  })

  it('hands over the reason the previous session ended exactly once', () => {
    sessionNoticeStorage.set('Tu sesión no es válida o expiró. Inicia sesión de nuevo.')
    const store = useAuthStore()

    expect(store.takeSessionNotice()).toBe(
      'Tu sesión no es válida o expiró. Inicia sesión de nuevo.',
    )
    expect(store.takeSessionNotice()).toBe('')
  })

  it('bootstrap does nothing without a token', async () => {
    const store = useAuthStore()

    await store.bootstrap()

    expect(authService.me).not.toHaveBeenCalled()
  })
})
