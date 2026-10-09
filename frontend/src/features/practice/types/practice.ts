import type { RadioCardOption } from '@/shared/components/ui/types'
import type {
  PracticeGoal,
  PracticeJudge,
  PracticeLevel,
  PracticeProfile,
  RatedJudge,
} from 'types/practice'

/** What the profile form asks; the known patterns are picked apart. */
export type PracticeAnswers = Omit<PracticeProfile, 'known_pattern_ids'>

export const GOAL_OPTIONS: (RadioCardOption & { value: PracticeGoal })[] = [
  {
    value: 'interview',
    label: 'Entrevistas',
    description: 'Problemas tipo LeetCode para entrevistas técnicas.',
    icon: 'bi-briefcase',
  },
  {
    value: 'competitive',
    label: 'Programación competitiva',
    description: 'Codeforces, AtCoder y CSES, hasta técnicas de nivel ICPC.',
    icon: 'bi-trophy',
  },
  {
    value: 'both',
    label: 'Ambos',
    description: 'Todo el catálogo.',
    icon: 'bi-layers',
  },
]

export const LEVEL_OPTIONS: (RadioCardOption & { value: PracticeLevel })[] = [
  {
    value: 'beginner',
    label: 'Empezando',
    description: 'Estás aprendiendo los fundamentos.',
    icon: 'bi-reception-1',
  },
  {
    value: 'intermediate',
    label: 'Intermedio',
    description: 'Resuelves problemas medios sin ayuda.',
    icon: 'bi-reception-3',
  },
  {
    value: 'advanced',
    label: 'Avanzado',
    description: 'Resuelves problemas difíciles o compites seguido.',
    icon: 'bi-reception-4',
  },
]

export const JUDGES: PracticeJudge[] = ['leetcode', 'codeforces', 'atcoder', 'cses']

export const RATED_JUDGES: RatedJudge[] = ['codeforces', 'atcoder']

/** Where each goal usually practises: preselected until the user picks their own judges. */
export const DEFAULT_JUDGES: Record<PracticeGoal, PracticeJudge[]> = {
  interview: ['leetcode'],
  competitive: ['codeforces', 'atcoder', 'cses'],
  both: ['leetcode', 'codeforces', 'atcoder', 'cses'],
}

export const GOAL_LABEL: Record<PracticeGoal, string> = Object.fromEntries(
  GOAL_OPTIONS.map((option) => [option.value, option.label]),
) as Record<PracticeGoal, string>

export const LEVEL_LABEL: Record<PracticeLevel, string> = Object.fromEntries(
  LEVEL_OPTIONS.map((option) => [option.value, option.label]),
) as Record<PracticeLevel, string>
