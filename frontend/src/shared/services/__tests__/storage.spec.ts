import { beforeEach, describe, expect, it } from 'vitest'

import { authTokenStorage } from '@/shared/services/storage'

describe('authTokenStorage', () => {
  beforeEach(() => localStorage.clear())

  it('persists the token under the corex.auth.token key', () => {
    authTokenStorage.set('1|secret')
    expect(localStorage.getItem('corex.auth.token')).toBe('1|secret')
    expect(authTokenStorage.get()).toBe('1|secret')
  })

  it('returns null when no token is stored', () => {
    expect(authTokenStorage.get()).toBeNull()
  })

  it('clears the token', () => {
    authTokenStorage.set('1|secret')
    authTokenStorage.clear()
    expect(authTokenStorage.get()).toBeNull()
  })
})
