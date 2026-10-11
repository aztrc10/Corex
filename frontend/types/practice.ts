/** Contract types of the practice profile: what a user practises for, as `/user/practice` stores it. */
import type { PatternTrack, ProblemPlatform } from 'types/memory'

/**
 * Interview prep, competitive programming, or improving one's problem solving with the classic
 * patterns. A goal is not a pattern track: `general` practises the interview catalogue.
 */
export type PracticeGoal = 'interview' | 'competitive' | 'general'

/** The pattern track a goal practises; `both` is a pattern's track, never a goal's. */
export type GoalTrack = Exclude<PatternTrack, 'both'>

export type PracticeLevel = 'beginner' | 'intermediate' | 'advanced'

/** A recognized judge; a problem on any other site cannot be preferred. */
export type PracticeJudge = Exclude<ProblemPlatform, 'other'>

/** The judges that rate their problems, where a user may give their own rating. */
export type RatedJudge = 'codeforces' | 'atcoder'

export type PracticeProfile = {
  goal: PracticeGoal
  level: PracticeLevel
  platforms: PracticeJudge[]
  ratings: Partial<Record<RatedJudge, number>>
  /** Patterns the user declared they already know; they still prove it with a report. */
  known_pattern_ids: number[]
  /** Competitive only: the highest tier their goal reaches. Absent, the whole track is their goal. */
  target_tier?: number | null
  /** Interview only: the day of their interview (`YYYY-MM-DD`); reviews are kept before it. */
  interview_date?: string | null
  /** When the profile was last saved: the rating reminder counts from here (ISO 8601). */
  ratings_checked_at?: string
}

/** A judge whose typed rating looks behind: `solved_above` problems rated `above` or more, since the last save. */
export type RatingReminder = {
  platform: RatedJudge
  rating: number
  above: number
  solved_above: number
}
