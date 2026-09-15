import type {
  MemoryStrength,
  PatternState,
  PatternStateName,
  PatternSummary,
  ProblemDifficulty,
  ReportResult,
} from 'types/memory'

export type ReportOrder = 'latest' | 'oldest'

/** The pattern's memory as it is today, attached to every report by the API. */
export type ReportPatternState = {
  state: PatternStateName
  stability: number | null
  difficulty: number | null
  /** Recall probability stored at the last review. */
  retrievability: number | null
  /** Recall probability right now; null until the state has a stability. */
  retention: number | null
  strength: MemoryStrength
  last_review: string | null
  next_review_due: string | null
}

export type ReportProblem = {
  id: number
  problem_name: string
  slug: string
  url: string | null
  difficulty: ProblemDifficulty | null
}

export type ReportItem = {
  id: number
  result: ReportResult
  /** Milliseconds. */
  review_duration: number | null
  created_at: string
  problem: ReportProblem
  pattern: PatternSummary
  /** Missing when the pattern has no memory state yet. */
  pattern_state?: ReportPatternState
}

export type ReportPayload = {
  problem_id: number
  pattern_id: number
  result: ReportResult
  /** Milliseconds, or null when the attempt was not timed. */
  review_duration: number | null
}

export type ReportFeedbackMeta = {
  schedule_advanced: boolean
  strength: MemoryStrength
  /** The pattern was already scheduled far out: the attempt is saved, the schedule is not moved. */
  cooldown_active: boolean
  cooldown_remaining_hours: number | null
  /** Retention the pattern had when this attempt arrived; null on a first review or a cooldown. */
  retention_on_arrival: number | null
  next_review_due: string | null
}

/** A recorded attempt: the API feedback plus the pattern it was practiced under. */
export type ReportFeedback = {
  message: string
  state: PatternState
  meta: ReportFeedbackMeta
  pattern: PatternSummary
}

/** A problem of the user catalog, with the patterns it can be practiced under. */
export type ProblemOption = ReportProblem & { patterns: PatternSummary[] }

export type ReportFilters = {
  from: string
  to: string
  pattern_id: number | ''
  result: ReportResult | ''
  order: ReportOrder
  page: number
}

export type ProblemFilters = {
  problem_name: string
  difficulty: ProblemDifficulty | ''
  /** Pattern slug. */
  pattern: string
  page: number
}
