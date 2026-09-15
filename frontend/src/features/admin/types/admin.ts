export type Tier = 1 | 2 | 3
export type Difficulty = 'easy' | 'medium' | 'hard'

export interface Pattern {
  id: number
  pattern_name: string
  slug: string
  tier: Tier
  description: string | null
  sort_order: number | null
  problems_per_pattern?: number
  created_at: string
  updated_at: string
}

export interface PatternPayload {
  pattern_name?: string
  tier?: Tier
  description?: string | null
  sort_order?: number | null
}

export interface Problem {
  id: number
  problem_name: string
  slug: string
  url: string | null
  description: string | null
  difficulty: Difficulty | null
  patterns?: Pattern[]
  created_at?: string
  updated_at?: string
}

export interface ProblemPayload {
  problem_name?: string
  /** Required on create: a problem is always linked to at least one pattern. */
  pattern_ids?: number[]
  url?: string | null
  description?: string | null
  difficulty?: Difficulty | null
}

/** Links a pattern to one prerequisite; the edge has no other fields. */
export interface PrerequisitePayload {
  prerequisite_pattern_id: number
}

/** Laravel paginator `meta`. `from`/`to` are null on an empty page. */
export interface Pagination {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export const TIER_OPTIONS: { value: Tier; label: string }[] = [
  { value: 1, label: 'Tier 1' },
  { value: 2, label: 'Tier 2' },
  { value: 3, label: 'Tier 3' },
]

/** Compact variant for the segmented control inside the pattern form. */
export const TIER_SEGMENTS: { value: Tier; label: string }[] = [
  { value: 1, label: '1' },
  { value: 2, label: '2' },
  { value: 3, label: '3' },
]

export const DIFFICULTY_OPTIONS: { value: Difficulty; label: string }[] = [
  { value: 'easy', label: 'Fácil' },
  { value: 'medium', label: 'Media' },
  { value: 'hard', label: 'Difícil' },
]

export const DIFFICULTY_LABEL: Record<Difficulty, string> = {
  easy: 'Fácil',
  medium: 'Media',
  hard: 'Difícil',
}
