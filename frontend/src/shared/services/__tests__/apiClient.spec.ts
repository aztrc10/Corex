import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import type { InternalAxiosRequestConfig } from 'axios'

import { apiClient } from '@/shared/services/apiClient'
import { authTokenStorage, sessionNoticeStorage } from '@/shared/services/storage'

interface Handler<T> {
  fulfilled: (value: T) => T
  rejected: (error: unknown) => unknown
}

const requestHandler = (
  apiClient.interceptors.request as unknown as {
    handlers: Handler<InternalAxiosRequestConfig>[]
  }
).handlers[0]!

const responseHandler = (
  apiClient.interceptors.response as unknown as { handlers: Handler<unknown>[] }
).handlers[0]!

function runRequest(): InternalAxiosRequestConfig {
  return requestHandler.fulfilled({ headers: {} } as InternalAxiosRequestConfig)
}

const originalLocation = window.location

function stubLocation(pathname: string, search = '') {
  Object.defineProperty(window, 'location', {
    configurable: true,
    value: { pathname, search, href: '' },
  })
}

beforeEach(() => {
  localStorage.clear()
  sessionStorage.clear()
})
afterEach(() => {
  Object.defineProperty(window, 'location', { configurable: true, value: originalLocation })
})

describe('apiClient request interceptor — bearer token', () => {
  it('attaches Authorization when a token is stored', () => {
    authTokenStorage.set('1|token')
    expect(runRequest().headers.Authorization).toBe('Bearer 1|token')
  })

  it('sends no Authorization header when there is no token', () => {
    expect(runRequest().headers.Authorization).toBeUndefined()
  })
})

describe('apiClient response interceptor — rejected session handling', () => {
  it('clears the token and redirects to login on 401', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/app/x')

    await expect(responseHandler.rejected({ response: { status: 401 } })).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBeNull()
    expect(window.location.href).toBe('/auth/login?redirect=%2Fapp%2Fx')
  })

  it('clears the token but does not redirect when already under /auth/', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/auth/login')

    await expect(responseHandler.rejected({ response: { status: 401 } })).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBeNull()
    expect(window.location.href).toBe('')
  })

  it('clears the token and redirects to login when the account is deactivated', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/app/x')

    await expect(
      responseHandler.rejected({
        response: { status: 403, data: { type: 'https://corex.app/problems/account-inactive' } },
      }),
    ).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBeNull()
    expect(window.location.href).toBe('/auth/login?redirect=%2Fapp%2Fx')
  })

  it('keeps the API message for the login page when it redirects', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/app/x')
    const detail = 'Tu cuenta está desactivada. Contacta a un administrador.'

    await expect(
      responseHandler.rejected({
        response: {
          status: 403,
          data: { type: 'https://corex.app/problems/account-inactive', detail },
        },
      }),
    ).rejects.toBeTruthy()

    expect(sessionNoticeStorage.take()).toBe(detail)
  })

  it('keeps no message when the rejection happens on an auth page', async () => {
    stubLocation('/auth/login')

    await expect(
      responseHandler.rejected({ response: { status: 401, data: { detail: 'Credenciales' } } }),
    ).rejects.toBeTruthy()

    expect(sessionNoticeStorage.take()).toBeNull()
  })

  it('leaves the token untouched on a plain 403', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/admin/patterns')

    await expect(
      responseHandler.rejected({
        response: { status: 403, data: { type: 'https://corex.app/problems/forbidden' } },
      }),
    ).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBe('1|token')
    expect(window.location.href).toBe('')
  })

  it('leaves the token untouched on a non-401 error', async () => {
    authTokenStorage.set('1|token')
    stubLocation('/app/x')

    await expect(responseHandler.rejected({ response: { status: 500 } })).rejects.toBeTruthy()

    expect(authTokenStorage.get()).toBe('1|token')
    expect(window.location.href).toBe('')
  })
})
