import { describe, expect, it } from 'vitest'

import { tierLabel, tierNote } from '@/shared/utils/tier'

describe('tierNote', () => {
  it('names the known tiers and stays quiet about the rest', () => {
    expect(tierNote(1)).toBe('Fundamentos')
    expect(tierNote(4)).toBe('Competitivo')
    expect(tierNote(9)).toBe('')
  })
})

describe('tierLabel', () => {
  it('spells the tier out with its meaning, or alone when it has none', () => {
    expect(tierLabel(2)).toBe('Tier 2 · Estructuras')
    expect(tierLabel(9)).toBe('Tier 9')
  })
})
