import { describe, expect, it } from 'vitest'

import { normalizeEmail } from '@/features/auth/utils/email'

describe('normalizeEmail', () => {
  it('trims and lowercases the address', () => {
    expect(normalizeEmail('  Azael.Ramos@Gmail.COM ')).toBe('azael.ramos@gmail.com')
  })
})
