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

/** Room left under the lowest point, so the curve never sits on the bottom edge. */
const DOMAIN_FLOOR_PADDING = 0.04
/** The floor snaps to 5% steps, so the bottom tick is always a round number. */
const DOMAIN_FLOOR_STEPS = 20

/**
 * The y-range that frames a retention curve: from just under its lowest point (or the target,
 * whichever is lower) up to 100%. A 99%→88% forecast then fills the plot instead of hugging the
 * top of a 0–100% axis, and the target line always stays in view.
 */
export function retentionDomain(values: number[], target: number): [number, number] {
  const lowest = Math.min(...values, target)
  const floor = Math.floor((lowest - DOMAIN_FLOOR_PADDING) * DOMAIN_FLOOR_STEPS) / DOMAIN_FLOOR_STEPS

  return [Math.max(0, floor), 1]
}

/** Round y ticks for a 0–1 domain: 5% apart on a narrow range, 10% or 20% on wider ones. */
export function percentTicks([min, max]: [number, number]): number[] {
  const span = max - min
  const step = span <= 0.25 ? 0.05 : span <= 0.5 ? 0.1 : 0.2
  const ticks: number[] = []
  for (let value = Math.ceil(min / step - 1e-9) * step; value <= max + 1e-9; value += step) {
    // `+ 0` turns the -0 that rounding can leave at the bottom into a plain 0.
    ticks.push(Math.round(value * 100) / 100 + 0)
  }

  return ticks
}
