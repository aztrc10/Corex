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
    description:
      'Los patrones que piden las entrevistas técnicas. Si tienes fecha, tus repasos se acomodan para que llegues listo.',
    icon: 'bi-briefcase',
  },
  {
    value: 'competitive',
    label: 'Programación competitiva',
    description:
      'Codeforces, AtCoder y CSES hasta técnicas avanzadas. Eliges hasta qué nivel quieres llegar.',
    icon: 'bi-trophy',
  },
  {
    value: 'general',
    label: 'Mejorar mi lógica',
    description: 'Los patrones clásicos de algoritmia, a tu ritmo y sin fecha.',
    icon: 'bi-lightbulb',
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

/**
 * How far a competitive goal reaches, as the highest tier it covers. Described by technique, since
 * CSES and LeetCode have no rating; the rough rating of each tier is shown only on the judges that
 * rate their problems and the user picked.
 */
export const TARGET_TIERS: {
  tier: number
  description: string
  ratings: Record<RatedJudge, string>
}[] = [
  {
    tier: 2,
    description: 'Greedy, búsqueda binaria, DP básica y recorridos de grafos.',
    ratings: { codeforces: '~1400', atcoder: '~800' },
  },
  {
    tier: 3,
    description: 'Union-Find, Dijkstra, Trie y las DP clásicas.',
    ratings: { codeforces: '~1800', atcoder: '~1200' },
  },
  {
    tier: 4,
    description: 'Segment tree, LCA, hashing y DP con bitmask.',
    ratings: { codeforces: '~2100', atcoder: '~1600' },
  },
  {
    tier: 5,
    description: 'Flujos, FFT y descomposiciones: todo el catálogo.',
    ratings: { codeforces: '2100+', atcoder: '1600+' },
  },
]

export const JUDGES: PracticeJudge[] = ['leetcode', 'codeforces', 'atcoder', 'cses']

export const RATED_JUDGES: RatedJudge[] = ['codeforces', 'atcoder']

/** Where each goal usually practises: preselected until the user picks their own judges. */
export const DEFAULT_JUDGES: Record<PracticeGoal, PracticeJudge[]> = {
  interview: ['leetcode'],
  competitive: ['codeforces', 'atcoder', 'cses'],
  general: ['leetcode'],
}

export const GOAL_LABEL: Record<PracticeGoal, string> = Object.fromEntries(
  GOAL_OPTIONS.map((option) => [option.value, option.label]),
) as Record<PracticeGoal, string>

export const LEVEL_LABEL: Record<PracticeLevel, string> = Object.fromEntries(
  LEVEL_OPTIONS.map((option) => [option.value, option.label]),
) as Record<PracticeLevel, string>
