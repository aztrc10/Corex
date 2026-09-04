import { beforeEach, describe, expect, it } from 'vitest'
import type { RouteLocationNormalized } from 'vue-router'

import { authGuard } from '@/app/router/guards'
import { authTokenStorage } from '@/shared/services/storage'

type Meta = { requiresAuth?: boolean; guestOnly?: boolean }

// Minimal `to` route stub: the guard only reads `matched[].meta`, `fullPath`.
function route(meta: Meta, fullPath = '/app/dashboard'): RouteLocationNormalized {
  return { matched: [{ meta }], meta, fullPath } as unknown as RouteLocationNormalized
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
    expect(authGuard(route({ guestOnly: true }, '/auth/login'))).toEqual({ name: 'home' })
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
