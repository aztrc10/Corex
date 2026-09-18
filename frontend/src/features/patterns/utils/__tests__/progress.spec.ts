import { describe, expect, it } from 'vitest'

import { parseApiDate } from '@/shared/utils/date'
import {
  curvePoints,
  intervalProgress,
  pointsDifference,
  strengthScale,
} from '@/features/patterns/utils/progress'
import type { PatternState } from 'types/memory'

const levels = { fragile_below: 7, solid_from: 21 }

describe('intervalProgress', () => {
  it('measures the consumed share of the scheduled interval', () => {
    const state = {
      last_review: '2026-09-08T10:00:00.000000Z',
      next_review_due: '2026-09-20T10:00:00.000000Z',
    } as PatternState

    const progress = intervalProgress(state, parseApiDate('2026-09-16T10:00:00Z')!)

    expect(progress?.elapsedDays).toBeCloseTo(8)
    expect(progress?.intervalDays).toBeCloseTo(12)
    expect(progress?.ratio).toBeCloseTo(8 / 12)
    expect(progress?.remainingDays).toBeCloseTo(4)
  })

  it('is null without a review schedule', () => {
    expect(intervalProgress({ last_review: null } as PatternState, new Date())).toBeNull()
  })
})

describe('strengthScale', () => {
  it('points a fragile pattern to the growing level', () => {
    expect(strengthScale(5, levels)).toMatchObject({ nextLevel: 'growing', daysToNext: 2 })
  })

  it('fills the bar only up to the current stability, leaving room past solid', () => {
    const scale = strengthScale(12.4, levels)

    expect(scale.nextLevel).toBe('solid')
    expect(scale.daysToNext).toBeCloseTo(8.6)
    expect(scale.fillPct).toBeCloseTo((12.4 / 27.3) * 100, 1)
    expect(scale.growingFromPct).toBeCloseTo((7 / 27.3) * 100, 1)
    expect(scale.solidFromPct).toBeCloseTo((21 / 27.3) * 100, 1)
  })

  it('fills the whole bar once the pattern is far beyond solid', () => {
    expect(strengthScale(42, levels)).toMatchObject({
      nextLevel: null,
      daysToNext: 0,
      fillPct: 100,
    })
  })
})

describe('pointsDifference', () => {
  it('returns the signed difference in whole percentage points', () => {
    expect(pointsDifference(0.93, 0.9)).toBe(3)
    expect(pointsDifference(0.91, 1)).toBe(-9)
    expect(pointsDifference(0.9, 0.9)).toBe(0)
  })
})

describe('curvePoints', () => {
  it('turns the API curve into chart points', () => {
    const curve = {
      desired_retention: 0.9,
      points: [{ at: '2026-09-08T10:00:00.000000Z', retention: 1 }],
    }

    expect(curvePoints(curve)).toEqual([{ x: Date.parse('2026-09-08T10:00:00Z'), y: 1 }])
    expect(curvePoints(null)).toEqual([])
  })
})
