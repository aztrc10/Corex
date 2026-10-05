import { describe, expect, it } from 'vitest'

import { isKnownEmpty, queryKey } from '@/shared/utils/query'

const KEY = queryKey({ page: 1 })

describe('queryKey', () => {
  it('ignores params left unset, as the request does', () => {
    expect(queryKey({ name: undefined, page: 1 })).toBe(queryKey({ page: 1 }))
  })

  it('tells different params apart', () => {
    expect(queryKey({ page: 1 })).not.toBe(queryKey({ page: 2 }))
  })
})

describe('isKnownEmpty', () => {
  it('is empty once the API answered with nothing', () => {
    expect(isKnownEmpty({ status: 'ok', items: [], answeredFor: KEY }, KEY)).toBe(true)
  })

  it('stays empty while the same query reloads', () => {
    expect(isKnownEmpty({ status: 'loading', items: [], answeredFor: KEY }, KEY)).toBe(true)
  })

  it('knows nothing about a different query until it answers', () => {
    const other = queryKey({ page: 2 })

    expect(isKnownEmpty({ status: 'loading', items: [], answeredFor: KEY }, other)).toBe(false)
  })

  it('knows nothing before the first answer', () => {
    expect(isKnownEmpty({ status: 'idle', items: [], answeredFor: null }, KEY)).toBe(false)
    expect(isKnownEmpty({ status: 'loading', items: [], answeredFor: null }, KEY)).toBe(false)
  })

  it('is never empty with items or after an error', () => {
    expect(isKnownEmpty({ status: 'ok', items: [1], answeredFor: KEY }, KEY)).toBe(false)
    expect(isKnownEmpty({ status: 'error', items: [], answeredFor: KEY }, KEY)).toBe(false)
  })
})
