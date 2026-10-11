import type {
  MemoryStrength,
  PatternState,
  PatternSummary,
  PatternTier,
  PatternTrack,
  ReportResult,
  RetentionCurve,
} from 'types/memory'
import type { ReportProblem } from '@/features/reports/types/reports'
import type { RatingReminder } from 'types/practice'

export type AdminOverview = {
  active_users: number
  actual_patterns: number
  actual_problems: number
}

export type StrengthBreakdown = Record<MemoryStrength, number>

export type ResultBreakdown = Record<ReportResult, number>

/** PatternResource as serialised inside /user/overview (no counts or relations). */
export type OverviewPattern = {
  id: number
  pattern_name: string
  slug: string
  tier: PatternTier
  track: PatternTrack
  description: string | null
  sort_order: number | null
  created_at: string
  updated_at: string
}

export type UserOverviewMetrics = {
  total_reports: number
  reports_last_7_days: number
  solved_without_hint: number
  average_review_duration_ms: number | null
}

export type ReviewCounts = {
  pending: number
  overdue: number
  due_this_week: number
}

export type ActivityDay = {
  date: string
  count: number
}

export type ReviewQueueItem = {
  pattern: PatternSummary
  next_review_due: string
  /** Current probability of recall, 0–1; null while the state has no stability yet. */
  retention: number | null
}

export type LastPracticed = {
  pattern: OverviewPattern
  state: PatternState | null
  retention: number | null
  attempts: number
  strength: MemoryStrength | null
  curve: RetentionCurve | null
}

export type LastReport = {
  id: number
  result: ReportResult
  /** Milliseconds. */
  review_duration: number | null
  created_at: string
  problem: ReportProblem
  pattern: PatternSummary
}

export type UserOverview = {
  metrics: UserOverviewMetrics
  strength_breakdown: StrengthBreakdown
  reviews: ReviewCounts
  result_breakdown: ResultBreakdown
  activity: ActivityDay[]
  review_queue: ReviewQueueItem[]
  last_practiced: LastPracticed | null
  last_report: LastReport | null
  /** Competitive only: judges whose typed rating looks behind. */
  rating_check: RatingReminder[]
}
