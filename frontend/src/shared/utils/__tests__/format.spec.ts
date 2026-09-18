import { describe, expect, it } from 'vitest'

import {
  capitalize,
  clock,
  difficultyScore,
  duration,
  percent,
  plural,
  retentionPercent,
  stabilityDays,
} from '@/shared/utils/format'

describe('format', () => {
  it('formats durations, stability, difficulty and retention', () => {
    expect(clock(780_000)).toBe('13:00')
    expect(duration(1_260_000)).toBe('21 m 0 s')
    expect(stabilityDays(1.2931)).toBe('1.3 d')
    expect(difficultyScore(5.1122)).toBe('5.11')
    expect(percent(0.91)).toBe('91%')
    expect(retentionPercent(0.97)).toBe(97)
    expect(plural(1, 'intento', 'intentos')).toBe('intento')
    expect(capitalize('hace 8 días')).toBe('Hace 8 días')
  })

  it('falls back when the value is missing', () => {
    expect(clock(null)).toBe('—')
    expect(duration(null)).toBe('—')
    expect(stabilityDays(undefined)).toBe('—')
    expect(difficultyScore(null)).toBe('—')
    expect(percent(null)).toBe('—')
    expect(retentionPercent(null)).toBeUndefined()
  })
})
