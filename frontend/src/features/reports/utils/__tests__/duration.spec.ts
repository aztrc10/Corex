import { describe, expect, it } from 'vitest'

import { digitsOnly, durationError, toReviewDuration } from '@/features/reports/utils/duration'

describe('digitsOnly', () => {
  it('drops signs, decimals and exponents', () => {
    expect(digitsOnly('-4')).toBe('4')
    expect(digitsOnly('6.5')).toBe('65')
    expect(digitsOnly('1e3')).toBe('13')
  })
})

describe('durationError', () => {
  it('accepts empty seconds or 0 to 59', () => {
    expect(durationError('')).toBe('')
    expect(durationError('0')).toBe('')
    expect(durationError('59')).toBe('')
  })

  it('rejects seconds above 59', () => {
    expect(durationError('60')).toBe('Los segundos van de 0 a 59.')
  })
})

describe('toReviewDuration', () => {
  it('converts minutes and seconds to milliseconds', () => {
    expect(toReviewDuration('6', '41')).toBe(401_000)
    expect(toReviewDuration('', '45')).toBe(45_000)
    expect(toReviewDuration('2', '')).toBe(120_000)
  })

  it('is null when the attempt was not timed', () => {
    expect(toReviewDuration('', '')).toBeNull()
  })
})
