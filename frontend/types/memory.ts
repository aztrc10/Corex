/** Contract types of the FSRS memory model, shared by every feature that shows a pattern's memory. */

export type ReportResult = 'easy_solved' | 'solved' | 'hinted' | 'failed'

export type MemoryStrength = 'building' | 'fragile' | 'growing' | 'solid'

export type PatternStateName = 'learning' | 'review' | 'relearning'

export type ProblemDifficulty = 'easy' | 'medium' | 'hard'

/** Compact pattern shape nested in reports, problems and the review queue. */
export type PatternSummary = {
  id: number
  pattern_name: string
  slug: string
  tier: 1 | 2 | 3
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
  retrievability: number | null
  created_at: string
  updated_at: string
}
