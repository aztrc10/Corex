import type { ChartPoint } from '@/shared/components/charts/types'

/**
 * Linear interpolation of `y` at `x` over points sorted by `x`. Outside the series it holds the
 * first or last value; an empty series reads 0.
 */
export function valueAt(points: ChartPoint[], x: number): number {
  const after = points.findIndex((point) => point.x >= x)
  if (after === -1) return points[points.length - 1]?.y ?? 0
  if (after === 0) return points[0]!.y

  const a = points[after - 1]!
  const b = points[after]!

  return a.y + ((b.y - a.y) * (x - a.x)) / (b.x - a.x)
}
