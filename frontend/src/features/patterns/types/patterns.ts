import type { PaginationMeta } from 'types/api'
import type {
  PatternState,
  PatternSummary,
  PatternTier,
  PatternTrack,
  ProblemDifficulty,
  ProblemPlatform,
  ReportResult,
  RetentionCurve,
} from 'types/memory'
import type { ReportProblem } from '@/features/reports/types/reports'

export type PatternReviewFilter = 'overdue' | 'week' | 'unpracticed'

export type PatternOrder = 'catalog' | 'next_review'

export type PatternProblem = {
  id: number
  problem_name: string
  slug: string
  url: string | null
  platform: ProblemPlatform | null
  description: string | null
  difficulty: ProblemDifficulty | null
  /** The judge's own rating (Codeforces, or the AtCoder Problems estimate). */
  rating: number | null
}

/** A pattern of the catalog with its problems and the user's memory of it. */
export type PatternCatalogItem = PatternSummary & {
  track: PatternTrack
  description: string | null
  sort_order: number
  problems_per_pattern: number
  problems: PatternProblem[]
  /** Null while the user has never practiced the pattern. */
  state: PatternState | null
}

/** Review counts over the user's whole catalog; ignores the list filters. */
export type CatalogSummary = {
  total: number
  started: number
  unpracticed: number
  overdue: number
  oldest_overdue_due: string | null
  due_this_week: number
  due_tomorrow: number
  average_retention: number | null
}

export type PatternListMeta = PaginationMeta & { summary: CatalogSummary }

export type PatternDetail = PatternSummary & {
  track: PatternTrack
  description: string | null
  sort_order: number
  problems: PatternProblem[]
  prerequisites: PatternSummary[]
}

export type StrengthLevels = {
  fragile_below: number
  solid_from: number
}

export type AttemptStats = {
  total: number
  by_result: Record<ReportResult, number>
  first_at: string | null
  last_at: string | null
  last_failed_at: string | null
  streak_without_failures: number
}

export type PatternProgress = {
  pattern: PatternSummary & { description: string | null }
  state: PatternState | null
  curve: RetentionCurve | null
  /** Retention in `days` if the pattern is not reviewed before. */
  projection: { days: number; retention: number } | null
  strength_levels: StrengthLevels
  attempts: AttemptStats
}

/** The part of a report the pattern screens show. */
export type PatternAttempt = {
  id: number
  result: ReportResult
  /** Milliseconds. */
  review_duration: number | null
  created_at: string
  problem: ReportProblem
}

export type PatternFilters = {
  /** `mine`: the patterns of the user's goal (and any they practised); `all`: the whole catalogue. */
  scope: 'mine' | 'all'
  pattern_name: string
  tier: PatternTier | ''
  review: PatternReviewFilter | ''
  order: PatternOrder
  page: number
}
