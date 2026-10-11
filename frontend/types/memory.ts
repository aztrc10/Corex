/** Contract types of the FSRS memory model, shared by every feature that shows a pattern's memory. */

export type ReportResult = 'easy_solved' | 'solved' | 'hinted' | 'failed'

export type MemoryStrength = 'building' | 'fragile' | 'growing' | 'solid'

export type PatternStateName = 'learning' | 'review' | 'relearning'

export type ProblemDifficulty = 'easy' | 'medium' | 'hard'

/** Learning order of a pattern, from the foundations (1) to the specialist techniques (5). */
export type PatternTier = 1 | 2 | 3 | 4 | 5

/** Who practises a pattern: interview prep, competitive programming, or both. */
export type PatternTrack = 'interview' | 'competitive' | 'both'

/** Where a problem lives: a recognized judge, or any other site (catalog problems only). */
export type ProblemPlatform = 'leetcode' | 'codeforces' | 'atcoder' | 'cses' | 'other'

/**
 * Where the problem of a report came from: the catalog, a recognized judge outside the catalog, or
 * only a title the user typed.
 */
export type ProblemSource = 'catalog' | 'external' | 'custom'

/** Compact pattern shape nested in reports, problems and the review queue. */
export type PatternSummary = {
  id: number
  pattern_name: string
  slug: string
  tier: PatternTier
}

/** PatternStateResource: the user's FSRS memory state for one pattern. */
export type PatternState = {
  id: number
  pattern_id: number
  state: PatternStateName
  stability: number | null
  difficulty: number | null
  step: number | null
  last_review: string | null
  next_review_due: string | null
  /** Recall probability stored right after the last review. */
  retrievability: number | null
  /** Recall probability right now; null until the state has a stability. */
  retention: number | null
  strength: MemoryStrength
  created_at: string
  updated_at: string
}

export type RetentionPoint = {
  at: string
  retention: number
}

/** Forgetting curve sampled by the API from the last review onwards. */
export type RetentionCurve = {
  desired_retention: number
  points: RetentionPoint[]
}
