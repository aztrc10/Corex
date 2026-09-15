import { describe, expect, it } from 'vitest'

import { valueAt } from '@/shared/components/charts/series'

const points = [
  { x: 0, y: 1 },
  { x: 10, y: 0 },
]

describe('valueAt', () => {
  it('interpolates between the surrounding points', () => {
    expect(valueAt(points, 5)).toBe(0.5)
    expect(valueAt(points, 10)).toBe(0)
  })

  it('holds the edge values outside the series', () => {
    expect(valueAt(points, -3)).toBe(1)
    expect(valueAt(points, 12)).toBe(0)
  })

  it('reads 0 for an empty series', () => {
    expect(valueAt([], 5)).toBe(0)
  })
})
