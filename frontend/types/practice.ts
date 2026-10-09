/** Contract types of the practice profile: what a user practises for, as `/user/practice` stores it. */
import type { PatternTrack, ProblemPlatform } from 'types/memory'

/** Interview prep, competitive programming, or both; the same values as a pattern's track. */
export type PracticeGoal = PatternTrack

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
}
