import { describe, expect, it } from 'vitest'

import { collapsed, holePath } from '@/features/onboarding/utils/holePath'

/** Just the command letters, in order: the structure the browser needs to interpolate. */
function commands(path: string): string {
  return path.replace(/[^A-Za-z]/g, '').replace(/^pathevenodd/, '')
}

describe('holePath', () => {
  it('covers the viewport and cuts a rounded hole out of it', () => {
    const path = holePath(1000, 800, { x: 100, y: 200, width: 300, height: 120, radius: 18 })

    expect(path.startsWith('path(evenodd, "M0 0H1000V800H0Z')).toBe(true)
    expect(path).toContain('M118 200')
    expect(path).toContain('A18 18 0 0 1 400 218')
  })

  // The glide only works if every path shares one command list; a different shape would make the
  // browser jump instead of interpolating.
  it('keeps the same command list for any hole, collapsed ones included', () => {
    const shapes = [
      { x: 0, y: 0, width: 1000, height: 800, radius: 0 },
      { x: 12.5, y: 40.25, width: 88, height: 44, radius: 14 },
      collapsed({ x: 300, y: 300, width: 200, height: 100 }),
    ]

    const lists = shapes.map((hole) => commands(holePath(1000, 800, hole)))

    expect(new Set(lists).size).toBe(1)
  })

  it('clamps the radius to half the shorter side, so the arcs cannot overlap', () => {
    const path = holePath(1000, 800, { x: 0, y: 0, width: 40, height: 20, radius: 50 })

    expect(path).toContain('A10 10')
  })

  it('collapses a box to its own centre', () => {
    expect(collapsed({ x: 100, y: 50, width: 40, height: 20 })).toEqual({
      x: 120,
      y: 60,
      width: 0,
      height: 0,
      radius: 0,
    })
  })
})
