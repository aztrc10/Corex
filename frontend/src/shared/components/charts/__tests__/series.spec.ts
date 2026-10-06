import { describe, expect, it } from 'vitest'

import { percentTicks, retentionDomain, valueAt } from '@/shared/components/charts/series'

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

describe('retentionDomain', () => {
  it('frames a shallow forecast instead of a 0–100% axis', () => {
    expect(retentionDomain([0.99, 0.95, 0.88], 0.9)).toEqual([0.8, 1])
  })

  it('keeps the target in view when the curve stays above it', () => {
    expect(retentionDomain([1, 0.97], 0.9)).toEqual([0.85, 1])
  })

  it('never goes below zero', () => {
    expect(retentionDomain([0.02], 0.9)).toEqual([0, 1])
  })
})

describe('percentTicks', () => {
  it('steps by 5% on a narrow range and by 20% on the full one', () => {
    expect(percentTicks([0.8, 1])).toEqual([0.8, 0.85, 0.9, 0.95, 1])
    expect(percentTicks([0, 1])).toEqual([0, 0.2, 0.4, 0.6, 0.8, 1])
  })
})
