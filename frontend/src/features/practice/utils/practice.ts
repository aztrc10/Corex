import { formatCalendarDate } from '@/shared/utils/date'
import { upcomingInterview } from '@/shared/utils/practice'
import { tierLabel } from '@/shared/utils/tier'
import { DEFAULT_JUDGES, GOAL_LABEL, type PracticeAnswers } from '@/features/practice/types/practice'
import type { PracticeGoal, PracticeJudge, PracticeProfile } from 'types/practice'

/** A save that changes the goal or clears the upcoming interview date is confirmed first. */
export function confirmsChange(saved: PracticeProfile | null, answers: PracticeAnswers): boolean {
  if (!saved) return false

  return answers.goal !== saved.goal || (upcomingInterview(saved) !== null && !answers.interview_date)
}

/**
 * What a change takes away, if anything, always closing with what it keeps: the reviews, the memory,
 * the metrics and the known patterns never go with a goal.
 */
export function changeNotice(saved: PracticeProfile, answers: PracticeAnswers): string {
  const lost: string[] = []

  if (saved.goal === 'competitive' && answers.goal !== 'competitive') {
    lost.push(
      saved.target_tier
        ? `Se borrará tu meta (hasta ${tierLabel(saved.target_tier)}) y dejarás de ver tu avance hacia ella en el resumen.`
        : 'Dejarás de ver tu avance en el resumen.',
    )
  }

  const interview = upcomingInterview(saved)
  if (interview && !answers.interview_date) {
    lost.push(
      `Se borrará la fecha de tu entrevista (${formatCalendarDate(interview)}) y tus repasos volverán a su calendario normal.`,
    )
  }

  if (lost.length === 0) lost.push(`Verás los patrones de ${GOAL_LABEL[answers.goal]}.`)

  return `${lost.join(' ')} Tus repasos, tu memoria, tus métricas y los patrones que dominas se conservan.`
}

/**
 * A goal whose usual judges are all left out still works, but almost nothing it suggests would come
 * from the user's judges: say so, without changing what they picked.
 */
export function judgesHint(goal: PracticeGoal | null, platforms: PracticeJudge[]): string {
  if (!goal || platforms.length === 0) return ''
  if (DEFAULT_JUDGES[goal].some((judge) => platforms.includes(judge))) return ''

  return goal === 'competitive'
    ? 'Para programación competitiva, agrega Codeforces, AtCoder o CSES para que te sugiramos sus problemas.'
    : 'Los patrones de este modo tienen sobre todo problemas de LeetCode: agrégalo para que te sugiramos los suyos.'
}
