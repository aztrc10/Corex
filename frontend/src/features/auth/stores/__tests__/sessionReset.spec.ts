import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createApp } from 'vue'
import { createPinia, setActivePinia } from 'pinia'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { useReportsStore } from '@/features/reports/stores/reportsStore'
import { storeRegistry } from '@/shared/services/storeRegistry'
import * as authService from '@/features/auth/services/authService'

vi.mock('@/features/auth/services/authService')

function session(id: number, email: string) {
  const user = {
    id,
    name: email,
    username: null,
    email,
    role: 'user' as const,
    has_completed_onboarding: true,
    practice: null,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00Z',
  }

  return { data: { message: 'ok', data: user, meta: { token: `${id}|token` } } }
}

beforeEach(() => {
  localStorage.clear()
  sessionStorage.clear()
  vi.resetAllMocks()
  // Plugins only run once Pinia is installed in an app, as it is in main.ts.
  const pinia = createPinia()
  pinia.use(storeRegistry)
  createApp({}).use(pinia)
  setActivePinia(pinia)
})

describe('authStore — account switch in one tab', () => {
  it('drops the previous account data from feature stores on logout', async () => {
    vi.mocked(authService.login).mockResolvedValue(session(1, 'alice@example.com') as never)
    vi.mocked(authService.logout).mockResolvedValue(undefined as never)
    const auth = useAuthStore()
    const reports = useReportsStore()

    await auth.login({ email: 'alice@example.com', password: 'x' })
    reports.items = [{ id: 7 }] as never

    await auth.logout()

    expect(reports.items).toEqual([])
  })

  it('drops cached data when a different account signs in without logging out first', async () => {
    const auth = useAuthStore()
    const reports = useReportsStore()

    vi.mocked(authService.login).mockResolvedValueOnce(session(1, 'alice@example.com') as never)
    await auth.login({ email: 'alice@example.com', password: 'x' })
    reports.items = [{ id: 7 }] as never

    vi.mocked(authService.login).mockResolvedValueOnce(session(2, 'bob@example.com') as never)
    await auth.login({ email: 'bob@example.com', password: 'x' })

    expect(reports.items).toEqual([])
  })

  it('clears the onboarding tour session on logout', async () => {
    sessionStorage.setItem('corex.onboarding.session', JSON.stringify({ v: 1, stepId: 'x' }))
    const auth = useAuthStore()

    await auth.logout()

    expect(sessionStorage.getItem('corex.onboarding.session')).toBeNull()
  })
})
