import { exampleCurve, exampleState } from '@/features/onboarding/demo/forgetting'
import type { PatternState, RetentionCurve } from 'types/memory'

export type ProgressDemo = { state: PatternState; curve: RetentionCurve }

/**
 * What the "Proyección de olvido" card needs to draw: a memory five days into an eight-day
 * interval, so the projection shows the drop below the target that the step talks about.
 */
export function progressDemo(now: Date): ProgressDemo {
  const state = exampleState(now, 8, 5, 'growing')

  return { state, curve: exampleCurve(state) }
}
