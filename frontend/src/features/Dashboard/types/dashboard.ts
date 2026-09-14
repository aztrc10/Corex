export type AdminOverview = {
  active_users: number
  actual_patterns: number
  actual_problems: number
}

export type StrengthBreakdown = {
  building: number
  fragile: number
  growing: number
  solid: number
}

/** PatternResource as serialised inside /user/overview (no counts or relations). */
export type OverviewPattern = {
  id: number
  pattern_name: string
  slug: string
  tier: 1 | 2 | 3
  description: string | null
  sort_order: number | null
  created_at: string
  updated_at: string
}

/** PatternStateResource: the user's FSRS memory state for one pattern. */
export type PatternState = {
  id: number
  pattern_id: number
  state: 'learning' | 'review' | 'relearning'
  stability: number | null
  difficulty: number | null
  step: number | null
  last_review: string | null
  next_review_due: string | null
  retrievability: number | null
  created_at: string
  updated_at: string
}

export type UserOverview = {
  metrics: { total_reports: number }
  strength_breakdown: StrengthBreakdown
  last_practiced: { pattern: OverviewPattern; state: PatternState | null } | null
}
