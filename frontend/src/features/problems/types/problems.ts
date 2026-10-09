import type { PatternSummary, ProblemDifficulty, ProblemPlatform } from 'types/memory'

/** A pattern a catalog problem belongs to; the detail also brings the pattern's prerequisites. */
export type ProblemPattern = PatternSummary & { prerequisites?: PatternSummary[] }

/** A problem of the catalog, as the list and the detail return it. */
export type CatalogProblem = {
  id: number
  problem_name: string
  slug: string
  url: string | null
  platform: ProblemPlatform | null
  description: string | null
  difficulty: ProblemDifficulty | null
  /** The judge's own rating (Codeforces, or the AtCoder Problems estimate). */
  rating: number | null
  patterns: ProblemPattern[]
}

export type ProblemFilters = {
  problem_name: string
  difficulty: ProblemDifficulty | ''
  platform: ProblemPlatform | ''
  /** Pattern slug. */
  pattern: string
  page: number
}

/** What a pasted link points to, and the catalog problem when it is already there. */
export type ProblemLookup = {
  platform: Exclude<ProblemPlatform, 'other'>
  external_id: string
  /** The canonical link, rebuilt by the API. */
  url: string
  suggested_name: string
  problem: CatalogProblem | null
}
