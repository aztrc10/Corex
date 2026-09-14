import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import type { RouteLocationNormalized } from 'vue-router'

import { authGuard } from '@/app/router/guards'
import { authTokenStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'

type Meta = { requiresAuth?: boolean; guestOnly?: boolean; admin?: boolean }

// Minimal `to` route stub: the guard only reads `matched[].meta`, `fullPath`.
function route(meta: Meta, fullPath = '/app/dashboard'): RouteLocationNormalized {
  return { matched: [{ meta }], meta, fullPath } as unknown as RouteLocationNormalized
}

function user(role: User['role']): User {
  return {
    id: 1,
    name: 'Ada Lovelace',
    username: null,
    email: 'ada@corex.app',
    role,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
}

describe('authGuard (access control)', () => {
  beforeEach(() => localStorage.clear())

  it('blocks requiresAuth routes for anonymous visitors and keeps the redirect', () => {
    expect(authGuard(route({ requiresAuth: true }, '/app/x'))).toEqual({
      name: 'login',
      query: { redirect: '/app/x' },
    })
  })

  it('allows requiresAuth routes when a token is present', () => {
    authTokenStorage.set('1|token')
    expect(authGuard(route({ requiresAuth: true }))).toBe(true)
  })

  it('redirects authenticated visitors away from guestOnly routes', () => {
    authTokenStorage.set('1|token')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({ name: 'dashboard' })
  })

  it('allows guestOnly routes for anonymous visitors', () => {
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toBe(true)
  })

  it('allows public routes regardless of auth state', () => {
    expect(authGuard(route({}, '/'))).toBe(true)
    authTokenStorage.set('1|token')
    expect(authGuard(route({}, '/'))).toBe(true)
  })
})

describe('authGuard (admin routes)', () => {
  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
  })

  function signIn(role: User['role']) {
    authTokenStorage.set('1|token')
    useAuthStore().user = user(role)
  }

  it('lets an admin through', () => {
    signIn('admin')
    expect(authGuard(route({ requiresAuth: true, admin: true }, '/admin'))).toBe(true)
  })

  it('sends a signed-in non-admin to their own shell', () => {
    signIn('user')
    expect(authGuard(route({ requiresAuth: true, admin: true }, '/admin'))).toEqual({
      name: 'dashboard',
    })
  })

  it('still sends an anonymous visitor to login, keeping the redirect', () => {
    expect(authGuard(route({ requiresAuth: true, admin: true }, '/admin/patterns'))).toEqual({
      name: 'login',
      query: { redirect: '/admin/patterns' },
    })
  })

  it('lands an admin on the dashboard instead of a guestOnly route', () => {
    signIn('admin')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({
      name: 'dashboard',
    })
  })

  it('lands a non-admin on their shell instead of a guestOnly route', () => {
    signIn('user')
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({ name: 'dashboard' })
  })

  it('treats an unresolved session (token but no user) as non-admin', () => {
    authTokenStorage.set('1|token')
    expect(authGuard(route({ requiresAuth: true, admin: true }, '/admin'))).toEqual({
      name: 'dashboard',
    })
  })
})
