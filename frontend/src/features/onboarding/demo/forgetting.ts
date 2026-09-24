import { DESIRED_RETENTION } from '@/shared/utils/memory'
import type { MemoryStrength, PatternState, RetentionCurve } from 'types/memory'

const DAY_MS = 86_400_000
// Mirrors `app/Services/Fsrs/Retrievability.php` (FSRS-6), so the example curve is the shape the
// user will see once they practise: it crosses the target exactly when `elapsed === stability`.
const DECAY = -0.1542
const FACTOR = DESIRED_RETENTION ** (1 / DECAY) - 1
/** As `ForgettingCurve::detailed()`: 24 samples up to twice the scheduled interval. */
const SAMPLES = 24

export function retentionAfter(elapsedDays: number, stability: number): number {
  return (1 + (FACTOR * Math.max(0, elapsedDays)) / stability) ** DECAY
}

/**
 * A plausible memory for the examples: last reviewed `daysAgo` days ago, due after `stability`.
 * The strength is passed in rather than derived, so the backend's thresholds are not copied here.
 */
export function exampleState(
  now: Date,
  stability: number,
  daysAgo: number,
  strength: MemoryStrength,
): PatternState {
  const lastReview = new Date(now.getTime() - daysAgo * DAY_MS)
  const due = new Date(lastReview.getTime() + stability * DAY_MS)

  return {
    id: -1,
    pattern_id: -1,
    state: 'review',
    stability,
    difficulty: 5.2,
    step: null,
    last_review: lastReview.toISOString(),
    next_review_due: due.toISOString(),
    retrievability: 1,
    retention: retentionAfter(daysAgo, stability),
    strength,
    created_at: lastReview.toISOString(),
    updated_at: lastReview.toISOString(),
  }
}

/** The forgetting curve of `state`, sampled the way the API samples it. */
export function exampleCurve(state: PatternState): RetentionCurve {
  const start = new Date(state.last_review ?? 0).getTime()
  const stability = state.stability ?? 1
  const spanDays = Math.max(2 * stability, 1)

  return {
    desired_retention: DESIRED_RETENTION,
    points: Array.from({ length: SAMPLES + 1 }, (_, index) => {
      const days = (spanDays * index) / SAMPLES

      return {
        at: new Date(start + days * DAY_MS).toISOString(),
        retention: retentionAfter(days, stability),
      }
    }),
  }
}
