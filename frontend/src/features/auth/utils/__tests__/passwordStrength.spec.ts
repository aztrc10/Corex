import { describe, expect, it } from 'vitest'

import { passwordStrength } from '@/features/auth/utils/passwordStrength'

describe('passwordStrength', () => {
  it.each([
    ['', 0],
    ['short', 0],
    ['longenough', 1],
    ['LongEnough', 2],
    ['LongEnough1', 3],
    ['LongEnough1!', 4],
    ['a long lowercase passphrase', 2],
  ])('scores %j as %i', (password, score) => {
    expect(passwordStrength(password)).toBe(score)
  })
})
