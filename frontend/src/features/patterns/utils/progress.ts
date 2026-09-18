import type { ChartPoint } from '@/shared/components/charts/types'
import { parseApiDate } from '@/shared/utils/date'
import type { PatternState, RetentionCurve } from 'types/memory'
import type { StrengthLevels } from '@/features/patterns/types/patterns'

const DAY_MS = 86_400_000

export function curvePoints(curve: RetentionCurve | null): ChartPoint[] {
  return (curve?.points ?? []).flatMap((point) => {
    const at = parseApiDate(point.at)

    return at ? [{ x: at.getTime(), y: point.retention }] : []
  })
}

export type IntervalProgress = {
  elapsedDays: number
  intervalDays: number
  /** Share of the interval already consumed, capped at 1. */
  ratio: number
  /** Days until the review; negative once it is overdue. */
  remainingDays: number
}

/** How far the pattern is between its last review and the next one. */
export function intervalProgress(state: PatternState, now: Date): IntervalProgress | null {
  const last = parseApiDate(state.last_review)
  const due = parseApiDate(state.next_review_due)
  if (!last || !due) return null

  const intervalDays = Math.max(0, (due.getTime() - last.getTime()) / DAY_MS)
  const elapsedDays = Math.max(0, (now.getTime() - last.getTime()) / DAY_MS)

  return {
    elapsedDays,
    intervalDays,
    ratio: intervalDays > 0 ? Math.min(1, elapsedDays / intervalDays) : 1,
    remainingDays: (due.getTime() - now.getTime()) / DAY_MS,
  }
}

export type StrengthScale = {
  /** Share of the bar filled up to the current stability, 0–100. */
  fillPct: number
  /** Where the "growing" and "solid" levels start on that bar, 0–100. */
  growingFromPct: number
  solidFromPct: number
  nextLevel: 'growing' | 'solid' | null
  /** Stability days missing to reach `nextLevel`; 0 once solid. */
  daysToNext: number
}

/** Room past the "solid" threshold, so that band is visible on the bar. */
const SOLID_HEADROOM = 1.3

/** A 0–max bar of stability with the strength levels marked on it. */
export function strengthScale(stability: number, levels: StrengthLevels): StrengthScale {
  const max = Math.max(levels.solid_from * SOLID_HEADROOM, stability)
  const share = (days: number) => (days / max) * 100

  let nextLevel: StrengthScale['nextLevel'] = null
  let daysToNext = 0
  if (stability < levels.fragile_below) {
    nextLevel = 'growing'
    daysToNext = levels.fragile_below - stability
  } else if (stability < levels.solid_from) {
    nextLevel = 'solid'
    daysToNext = levels.solid_from - stability
  }

  return {
    fillPct: Math.min(100, share(stability)),
    growingFromPct: share(levels.fragile_below),
    solidFromPct: share(levels.solid_from),
    nextLevel,
    daysToNext,
  }
}

/** Signed difference between two retentions, in whole percentage points. */
export function pointsDifference(current: number, reference: number): number {
  return Math.round(current * 100) - Math.round(reference * 100)
}
