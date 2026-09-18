import { beforeEach, describe, expect, it, vi } from 'vitest'

import { authTokenStorage, sessionNoticeStorage } from '@/shared/services/storage'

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

  it('notifies when another tab changes the token or clears storage', () => {
    const callback = vi.fn<() => void>()
    authTokenStorage.onExternalChange(callback)

    window.dispatchEvent(new StorageEvent('storage', { key: 'corex.auth.token' }))
    window.dispatchEvent(new StorageEvent('storage', { key: null }))

    expect(callback).toHaveBeenCalledTimes(2)
  })

  it('ignores storage changes to other keys', () => {
    const callback = vi.fn<() => void>()
    authTokenStorage.onExternalChange(callback)

    window.dispatchEvent(new StorageEvent('storage', { key: 'corex.theme' }))

    expect(callback).not.toHaveBeenCalled()
  })
})

describe('sessionNoticeStorage', () => {
  beforeEach(() => sessionStorage.clear())

  it('hands the notice back once and then forgets it', () => {
    sessionNoticeStorage.set('Tu sesión no es válida o expiró. Inicia sesión de nuevo.')

    expect(sessionNoticeStorage.take()).toBe('Tu sesión no es válida o expiró. Inicia sesión de nuevo.')
    expect(sessionNoticeStorage.take()).toBeNull()
  })
})
