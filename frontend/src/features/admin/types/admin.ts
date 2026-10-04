import type { ProblemPlatform } from 'types/memory'

export type Tier = 1 | 2 | 3 | 4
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
  platform?: ProblemPlatform | null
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

/**
 * A judge problem outside the catalog that enough users reported: where it lives, how many
 * reported it, and how many practised it under each pattern.
 */
export interface ProblemCandidate {
  id: number
  platform: Exclude<ProblemPlatform, 'other'>
  external_id: string
  /** Canonical link, rebuilt by the API from the judge id. */
  url: string
  /** The title reporters used most, or the judge label when none gave one. */
  suggested_name: string
  reporters: number
  /** Most voted first. */
  votes: { pattern: Pick<Pattern, 'id' | 'pattern_name' | 'slug' | 'tier'>; votes: number }[]
  first_reported_at: string
  last_reported_at: string
}

/** The catalog data the admin gives a candidate; its link comes from the candidate. */
export interface CandidateApprovalPayload {
  problem_name: string
  pattern_ids: number[]
  difficulty: Difficulty | null
  description: string | null
}

/** Links a pattern to one prerequisite; the edge has no other fields. */
export interface PrerequisitePayload {
  prerequisite_pattern_id: number
}

/** Laravel paginator `meta`. `from`/`to` are null on an empty page. */
export const TIER_OPTIONS: { value: Tier; label: string }[] = [
  { value: 1, label: 'Tier 1' },
  { value: 2, label: 'Tier 2' },
  { value: 3, label: 'Tier 3' },
  { value: 4, label: 'Tier 4' },
]

/** Compact variant for the segmented control inside the pattern form. */
export const TIER_SEGMENTS: { value: Tier; label: string }[] = [
  { value: 1, label: '1' },
  { value: 2, label: '2' },
  { value: 3, label: '3' },
  { value: 4, label: '4' },
]

export const DIFFICULTY_OPTIONS: { value: Difficulty; label: string }[] = [
  { value: 'easy', label: 'Fácil' },
  { value: 'medium', label: 'Media' },
  { value: 'hard', label: 'Difícil' },
]
