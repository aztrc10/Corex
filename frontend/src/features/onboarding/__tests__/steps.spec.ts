import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { ONBOARDING_STEPS, sectionOf, tourSteps, type TourStep } from '@/features/onboarding/steps'
import type { PracticeProfile } from 'types/practice'

/** What fits one rendered line in the card's 312px text column; see the note in `steps.ts`. */
const TITLE_BUDGET = 42
const BODY_BUDGET = 49

function profile(overrides: Partial<PracticeProfile> = {}): PracticeProfile {
  return {
    goal: 'general',
    level: 'intermediate',
    platforms: ['leetcode'],
    ratings: {},
    known_pattern_ids: [],
    ...overrides,
  }
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(new Date('2026-10-08T15:00:00Z'))
})

afterEach(() => {
  vi.useRealTimers()
})

/** Every tour a user can get, so the rules below hold for each of them. */
const TOURS: [string, () => TourStep[]][] = [
  ['the base tour', () => ONBOARDING_STEPS],
  ['improving one’s logic', () => tourSteps(profile())],
  ['interview prep with a date', () => tourSteps(profile({ goal: 'interview', interview_date: '2026-11-12' }))],
  ['interview prep without a date', () => tourSteps(profile({ goal: 'interview' }))],
  ['competitive with a target', () => tourSteps(profile({ goal: 'competitive', target_tier: 3 }))],
  ['competitive without a target', () => tourSteps(profile({ goal: 'competitive' }))],
]

describe('ONBOARDING_STEPS', () => {
  it('walks eleven steps', () => {
    expect(ONBOARDING_STEPS).toHaveLength(11)
  })

  it('builds the pattern steps’ routes only once the pattern is known', () => {
    const detail = ONBOARDING_STEPS.find((step) => step.id === 'pattern-detail')!

    expect(detail.params?.({ patternSlug: null })).toBeNull()
    expect(detail.params?.({ patternSlug: 'two-pointers' })).toEqual({ pattern: 'two-pointers' })
  })
})

describe('tourSteps', () => {
  const ids = (steps: TourStep[]) => steps.map((step) => step.id)

  it('keeps the plain tour for someone improving their logic, or without a profile', () => {
    expect(tourSteps(profile())).toEqual(ONBOARDING_STEPS)
    expect(tourSteps(null)).toEqual(ONBOARDING_STEPS)
  })

  it('explains the competitive goal right after its anchors', () => {
    const steps = ids(tourSteps(profile({ goal: 'competitive', target_tier: 3 })))

    expect(steps).toHaveLength(14)
    expect(steps[steps.indexOf('curve') + 1]).toBe('goal-competitive-progress')
    expect(steps[steps.indexOf('catalogue') + 1]).toBe('goal-competitive-patterns')
    expect(steps[steps.length - 1]).toBe('goal-competitive-rating')
  })

  it('explains the interview goal and how its date moves the schedule', () => {
    const steps = ids(tourSteps(profile({ goal: 'interview' })))

    expect(steps).toHaveLength(13)
    expect(steps[steps.indexOf('catalogue') + 1]).toBe('goal-interview-patterns')
    expect(steps[steps.indexOf('schedule') + 1]).toBe('goal-interview-schedule')
  })

  it('shows the scope selector the goal step talks about, and where the rating is changed', () => {
    const competitive = tourSteps(profile({ goal: 'competitive', target_tier: 3 }))
    const interview = tourSteps(profile({ goal: 'interview' }))
    const step = (steps: TourStep[], id: string) => steps.find((item) => item.id === id)!

    expect(step(competitive, 'goal-competitive-patterns').target).toBe('patterns-scope')
    expect(step(interview, 'goal-interview-patterns').target).toBe('patterns-scope')
    expect(step(competitive, 'goal-competitive-rating')).toMatchObject({
      routeName: 'account',
      target: 'practice-profile',
      finishRoute: 'dashboard',
    })
  })

  it('tells someone with an interview date how it moves their reviews, and invites the others to add one', () => {
    const schedule = (date: string | null) =>
      tourSteps(profile({ goal: 'interview', interview_date: date })).find(
        (step) => step.id === 'goal-interview-schedule',
      )!

    expect(schedule('2026-11-12').title).toBe('Tus repasos caen antes de tu entrevista.')
    expect(schedule(null).title).toBe('¿Tienes entrevista? Agrega su fecha.')
  })
})

describe.each(TOURS)('%s', (_, steps) => {
  // Listing the offenders makes a failure say which line to shorten.
  it('keeps every step to two lines', () => {
    const tooLong = steps().flatMap((step) =>
      [
        [step.title, TITLE_BUDGET] as const,
        [step.body, BODY_BUDGET] as const,
      ]
        .filter(([line, budget]) => line.length > budget)
        .map(([line]) => `${step.id}: ${line}`),
    )

    expect(tooLong).toEqual([])
  })

  // The overlay blurs the nav, so the card is the only place left that says where the user is.
  it('names the section every step stands in', () => {
    const unnamed = steps().filter((step) => !sectionOf(step))

    expect(unnamed.map((step) => step.id)).toEqual([])
  })

  it('gives every step a unique id, a route and a target', () => {
    const ids = steps().map((step) => step.id)
    const incomplete = steps().filter((step) => !step.routeName || !step.target)

    expect(new Set(ids).size).toBe(ids.length)
    expect(incomplete.map((step) => step.id)).toEqual([])
  })

  // A demo that switched on or off between two steps on the same page would swap an empty state
  // for a chart under a moving spotlight. Neighbours on one route must agree.
  it('keeps one demo per route, so a page never reflows between its own steps', () => {
    const all = steps()
    const disagreeing = all.slice(1).filter((step, index) => {
      const previous = all[index]!

      return previous.routeName === step.routeName && previous.demo !== step.demo
    })

    expect(disagreeing.map((step) => step.id)).toEqual([])
  })

  it('has exactly one interactive step, and it waits for the next step’s route', () => {
    const all = steps()
    const interactive = all.map((step, index) => ({ step, index })).filter(({ step }) => step.interactive)

    expect(interactive).toHaveLength(1)
    const { step, index } = interactive[0]!
    expect(step.id).toBe('report-create')
    expect(step.interactive?.advanceOnRoute).toBe(all[index + 1]!.routeName)
  })
})
