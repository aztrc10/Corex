import type { LastPracticed, LastReport, UserOverview } from '@/features/Dashboard/types/dashboard'
import { exampleCurve, exampleState } from '@/features/onboarding/demo/forgetting'

/**
 * The dashboard's "Curva de aprendizaje" and "Tu último report" cards for an account that has not
 * practised yet. Only those two fields are replaced: the metrics, the strength card and the queue
 * stay real, which for a new account means empty.
 */
export function withCurveDemo(overview: UserOverview, now: Date): UserOverview {
  // Three days into a twelve-day interval: high on the curve, with the fall still ahead.
  const state = exampleState(now, 12, 3, 'growing')
  const pattern = {
    id: -1,
    pattern_name: 'Two Pointers',
    slug: 'two-pointers',
    tier: 1 as const,
    track: 'both' as const,
    description: null,
    sort_order: 0,
    created_at: state.created_at,
    updated_at: state.updated_at,
  }

  const lastPracticed: LastPracticed = {
    pattern,
    state,
    retention: state.retention,
    attempts: 3,
    strength: state.strength,
    curve: exampleCurve(state),
  }

  const lastReport: LastReport = {
    id: -1,
    result: 'solved',
    review_duration: 1_260_000,
    created_at: state.last_review ?? state.created_at,
    problem: {
      id: -1,
      problem_name: 'Container With Most Water',
      slug: 'container-with-most-water',
      url: null,
      difficulty: 'medium',
      platform: null,
      source: 'catalog',
    },
    pattern: { id: -1, pattern_name: 'Two Pointers', slug: 'two-pointers', tier: 1 },
  }

  return { ...overview, last_practiced: lastPracticed, last_report: lastReport }
}
