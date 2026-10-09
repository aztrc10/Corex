import type { PatternTrack, ProblemDifficulty, ProblemPlatform } from 'types/memory'
import type { PracticeGoal, PracticeProfile } from 'types/practice'

/**
 * Whether a pattern belongs to a goal. Without a goal, or with `both`, the whole catalogue does; a
 * pattern of both tracks belongs to every goal.
 */
export function inGoal(track: PatternTrack, goal: PracticeGoal | null | undefined): boolean {
  if (!goal || goal === 'both') return true

  return track === goal || track === 'both'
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
