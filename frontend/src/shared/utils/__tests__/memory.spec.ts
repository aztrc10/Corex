import { describe, expect, it } from 'vitest'

import { difficultyLevel } from '@/shared/utils/memory'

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
