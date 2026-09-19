import { describe, expect, it } from 'vitest'

import { difficultyLevel, RESULT_TONE, retentionTone, STRENGTH_TONE } from '@/shared/utils/memory'

describe('difficultyLevel', () => {
  it('puts the FSRS difficulty on the problem difficulty scale', () => {
    expect(difficultyLevel(1)).toBe('easy')
    expect(difficultyLevel(3.99)).toBe('easy')
    expect(difficultyLevel(4)).toBe('medium')
    expect(difficultyLevel(6.4)).toBe('medium')
    expect(difficultyLevel(7)).toBe('hard')
  })

  it('is null while the state has no difficulty yet', () => {
    expect(difficultyLevel(null)).toBeNull()
  })
})

describe('retentionTone', () => {
  it('is green on target, amber while close to it and red below', () => {
    expect(retentionTone(0.93)).toBe('success')
    expect(retentionTone(0.9)).toBe('success')
    expect(retentionTone(0.85)).toBe('warning')
    expect(retentionTone(0.8)).toBe('warning')
    expect(retentionTone(0.79)).toBe('danger')
  })

  it('is neutral without a measure', () => {
    expect(retentionTone(null)).toBe('default')
  })
})

describe('state tones', () => {
  it('colors a growing pattern and a hinted attempt amber', () => {
    expect(STRENGTH_TONE.growing).toBe('warning')
    expect(RESULT_TONE.hinted).toBe('warning')
  })
})
