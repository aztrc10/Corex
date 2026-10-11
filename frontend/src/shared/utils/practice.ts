import { daysUntilDate } from '@/shared/utils/date'
import type { PatternTrack, ProblemDifficulty, ProblemPlatform } from 'types/memory'
import type { GoalTrack, PracticeGoal, PracticeProfile } from 'types/practice'

/** Each goal in the few words a scope selector has room for. */
export const GOAL_SCOPE_LABEL: Record<PracticeGoal, string> = {
  interview: 'Entrevistas',
  competitive: 'Competitiva',
  general: 'Mejorar mi lógica',
}

/** The pattern track a goal practises: improving one's problem solving uses the interview one. */
export function goalTrack(goal: PracticeGoal): GoalTrack {
  return goal === 'competitive' ? 'competitive' : 'interview'
}

type ScopedPattern = { track: PatternTrack; tier: number }

type GoalScope = Pick<PracticeProfile, 'goal' | 'target_tier'>

/**
 * Whether a pattern belongs to the user's goal: it is on the goal's track (a pattern of both tracks
 * belongs to every goal) and, on a competitive goal with a target, within its tiers. Without a
 * profile the whole catalogue does.
 */
export function inGoal(pattern: ScopedPattern, profile: GoalScope | null | undefined): boolean {
  if (!profile) return true

  if (pattern.track !== 'both' && pattern.track !== goalTrack(profile.goal)) return false

  return profile.goal !== 'competitive' || !profile.target_tier || pattern.tier <= profile.target_tier
}

/** The interview date of a profile while it is still ahead; null outside the interview goal. */
export function upcomingInterview(
  profile: Pick<PracticeProfile, 'goal' | 'interview_date'> | null | undefined,
  now: Date = new Date(),
): string | null {
  const date = profile?.goal === 'interview' ? profile.interview_date : null

  return date && daysUntilDate(date, now) > 0 ? date : null
}

const DIFFICULTY_ORDER: Record<ProblemDifficulty, number> = { easy: 0, medium: 1, hard: 2 }

type OrderableProblem = {
  platform: ProblemPlatform | null
  difficulty: ProblemDifficulty | null
  rating: number | null
  problem_name: string
}

/**
 * A pattern's problems as a ladder for this user: the judges they practise on first, then easy to
 * hard, then by the judge's rating. Without a profile it is the plain ladder.
 */
export function orderForPractice<T extends OrderableProblem>(
  problems: T[],
  profile: PracticeProfile | null | undefined,
): T[] {
  const preferred = (problem: T) =>
    profile && problem.platform && profile.platforms.some((judge) => judge === problem.platform)
      ? 0
      : 1

  return [...problems].sort(
    (a, b) =>
      preferred(a) - preferred(b) ||
      (a.difficulty ? DIFFICULTY_ORDER[a.difficulty] : 3) -
        (b.difficulty ? DIFFICULTY_ORDER[b.difficulty] : 3) ||
      (a.rating ?? 0) - (b.rating ?? 0) ||
      a.problem_name.localeCompare(b.problem_name),
  )
}
