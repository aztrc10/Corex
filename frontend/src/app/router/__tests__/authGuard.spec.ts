import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, type RouteLocationNormalized } from 'vue-router'

import { createAppRouter } from '@/app/router'
import { authGuard } from '@/app/router/guards'
import { authTokenStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'

type Meta = { requiresAuth?: boolean; guestOnly?: boolean; role?: User['role'] }

// Minimal `to` route stub: the guard only reads `matched[].meta`, `fullPath` and `name`.
function route(meta: Meta, fullPath = '/app', name?: string): RouteLocationNormalized {
  return { matched: [{ meta }], meta, fullPath, name } as unknown as RouteLocationNormalized
}

function user(role: User['role']): User {
  return {
    id: 1,
    name: 'Ada Lovelace',
    username: null,
    email: 'ada@corex.app',
    role,
    has_completed_onboarding: true,
    practice: { goal: 'general', level: 'beginner', platforms: ['leetcode'], ratings: {}, known_pattern_ids: [] },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
}

function signIn(role: User['role']) {
  authTokenStorage.set('1|token')
  useAuthStore().user = user(role)
}

const userShell: Meta = { requiresAuth: true, role: 'user' }
const adminShell: Meta = { requiresAuth: true, role: 'admin' }

beforeEach(() => {
  localStorage.clear()
  setActivePinia(createPinia())
})

describe('authGuard (session)', () => {
  it('blocks requiresAuth routes for anonymous visitors and keeps the redirect', () => {
    expect(authGuard(route(userShell, '/app/x'))).toEqual({
      name: 'login',
      query: { redirect: '/app/x' },
    })
  })

  it('allows requiresAuth routes for a resolved session', () => {
    signIn('user')
    expect(authGuard(route({ requiresAuth: true }))).toBe(true)
  })

  it('sends a token without a resolved user to login, keeping the redirect', () => {
    authTokenStorage.set('1|token')
    expect(authGuard(route(adminShell, '/admin/patterns'))).toEqual({
      name: 'login',
      query: { redirect: '/admin/patterns' },
    })
  })

  it('lets a token without a resolved user reach the login page instead of looping', () => {
    authTokenStorage.set('1|token')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toBe(true)
  })

  it('allows guestOnly routes for anonymous visitors', () => {
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toBe(true)
  })

  it('allows public routes regardless of auth state', () => {
    expect(authGuard(route({}, '/'))).toBe(true)
    signIn('user')
    expect(authGuard(route({}, '/'))).toBe(true)
  })
})

describe('authGuard (role separation)', () => {
  it('lets a user into the user shell', () => {
    signIn('user')
    expect(authGuard(route(userShell, '/app/reports'))).toBe(true)
  })

  it('lets an admin into the admin shell', () => {
    signIn('admin')
    expect(authGuard(route(adminShell, '/admin/patterns'))).toBe(true)
  })

  it('sends an admin away from the user shell to the admin home', () => {
    signIn('admin')
    expect(authGuard(route(userShell, '/app/reports'))).toEqual({ name: 'admin.dashboard' })
    expect(useAuthStore().accessNotice).toBe('No tienes permisos para acceder a esa sección.')
  })

  it('sends a user away from the admin shell to the user home', () => {
    signIn('user')
    expect(authGuard(route(adminShell, '/admin/patterns'))).toEqual({ name: 'dashboard' })
    expect(useAuthStore().accessNotice).toBe('No tienes permisos para acceder a esa sección.')
  })

  it('lands an admin on the admin home instead of a guestOnly route', () => {
    signIn('admin')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({
      name: 'admin.dashboard',
    })
  })

  it('lands a user on the user home instead of a guestOnly route', () => {
    signIn('user')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({ name: 'dashboard' })
    expect(useAuthStore().accessNotice).toBe('')
  })
})

describe('authGuard on the real auth routes', () => {
  const router = createAppRouter(createMemoryHistory())
  const resolve = (path: string) => router.resolve(path) as RouteLocationNormalized

  it('lets a signed-in browser open the emailed verification and reset links', () => {
    signIn('admin')
    expect(authGuard(resolve('/auth/verify-email?id=3&hash=abc&expires=1&signature=def'))).toBe(true)
    expect(authGuard(resolve('/auth/reset-password?token=abc&email=a%40b.co'))).toBe(true)
  })

  it('still sends a signed-in browser away from every guest screen', () => {
    signIn('user')
    for (const path of [
      '/auth/login',
      '/auth/register',
      '/auth/register/sent',
      '/auth/forgot-password',
      '/auth/forgot-password/sent',
    ]) {
      expect(authGuard(resolve(path))).toEqual({ name: 'dashboard' })
    }
  })
})

describe('authGuard (practice setup)', () => {
  function signInWithoutProfile() {
    signIn('user')
    useAuthStore().user!.practice = null
  }

  it('takes a user who has not set up their practice to the setup first, keeping where they were going', () => {
    signInWithoutProfile()

    expect(authGuard(route(userShell, '/app/roadmap', 'roadmap'))).toEqual({
      name: 'practice.setup',
      query: { redirect: '/app/roadmap' },
    })
  })

  it('sends the dashboard to the setup without a redirect, since it is where the setup ends', () => {
    signInWithoutProfile()

    expect(authGuard(route(userShell, '/app', 'dashboard'))).toEqual({ name: 'practice.setup', query: {} })
  })

  it('lets that user open the setup itself', () => {
    signInWithoutProfile()

    expect(authGuard(route(userShell, '/app/setup', 'practice.setup'))).toBe(true)
  })

  it('sends a user who already set up their practice away from the setup, which runs once', () => {
    signIn('user')

    expect(authGuard(route(userShell, '/app/setup', 'practice.setup'))).toEqual({ name: 'dashboard' })
  })

  it('never sends an admin to the setup', () => {
    signIn('admin')
    useAuthStore().user!.practice = null

    expect(authGuard(route(adminShell, '/admin', 'admin.dashboard'))).toBe(true)
  })
})
