import type { ProblemOption } from '@/features/reports/types/reports'
import type { MemoryStrength, PatternStateName, PatternSummary } from 'types/memory'

/** The pattern's memory as the queue reports it: enough to explain why this step is due. */
export type ReviewQueueState = {
  state: PatternStateName
  stability: number | null
  difficulty: number | null
  /** Recall probability right now; null until the state has a stability. */
  retention: number | null
  strength: MemoryStrength
  last_review: string | null
  next_review_due: string | null
}

/** A problem shaped like the catalogue, so the report form consumes it without another request. */
export type SuggestedProblem = ProblemOption & {
  /** Last time the user reported this problem under this pattern; null when never attempted. */
  last_attempted_at: string | null
}

/** One step of the guided review. */
export type ReviewQueueItem = {
  pattern: PatternSummary
  state: ReviewQueueState
  due_date: string
  is_overdue: boolean
  suggested_problem: SuggestedProblem | null
}

export type ReviewQueue = {
  today: string
  /** How far ahead the queue looks, in hours; beyond it FSRS would freeze the schedule. */
  horizon_hours: number
  items: ReviewQueueItem[]
}
