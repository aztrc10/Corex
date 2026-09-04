import { describe, expect, it } from 'vitest'

import { safeInternalRedirect } from '@/shared/utils/redirect'

describe('safeInternalRedirect', () => {
  it('accepts a single-slash internal path', () => {
    expect(safeInternalRedirect('/app/dashboard')).toBe('/app/dashboard')
    expect(safeInternalRedirect('/')).toBe('/')
  })

  it('rejects protocol-relative and backslash-tricked paths (open redirect)', () => {
    expect(safeInternalRedirect('//evil.com')).toBeNull()
    expect(safeInternalRedirect('/\\evil.com')).toBeNull()
  })

  it('rejects absolute URLs', () => {
    expect(safeInternalRedirect('https://evil.com')).toBeNull()
    expect(safeInternalRedirect('http://evil.com')).toBeNull()
  })

  it('rejects non-path and non-string values', () => {
    expect(safeInternalRedirect('app/dashboard')).toBeNull()
    expect(safeInternalRedirect('')).toBeNull()
    expect(safeInternalRedirect(undefined)).toBeNull()
    expect(safeInternalRedirect(null)).toBeNull()
    expect(safeInternalRedirect(['/app', '/x'])).toBeNull()
  })
})
