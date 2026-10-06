import { describe, expect, it } from 'vitest'

import { ONBOARDING_STEPS, sectionOf } from '@/features/onboarding/steps'

/** What fits one rendered line in the card's 312px text column; see the note in `steps.ts`. */
const TITLE_BUDGET = 42
const BODY_BUDGET = 49

describe('ONBOARDING_STEPS', () => {
  it('walks eleven steps', () => {
    expect(ONBOARDING_STEPS).toHaveLength(11)
  })

  // Listing the offenders makes a failure say which line to shorten.
  it('keeps every step to two lines', () => {
    const tooLong = ONBOARDING_STEPS.flatMap((step) =>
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
    const unnamed = ONBOARDING_STEPS.filter((step) => !sectionOf(step))

    expect(unnamed.map((step) => step.id)).toEqual([])
  })

  it('gives every step a unique id, a route and a target', () => {
    const ids = ONBOARDING_STEPS.map((step) => step.id)
    const incomplete = ONBOARDING_STEPS.filter((step) => !step.routeName || !step.target)

    expect(new Set(ids).size).toBe(ids.length)
    expect(incomplete.map((step) => step.id)).toEqual([])
  })

  // A demo that switched on or off between two steps on the same page would swap an empty state
  // for a chart under a moving spotlight. Neighbours on one route must agree.
  it('keeps one demo per route, so a page never reflows between its own steps', () => {
    const disagreeing = ONBOARDING_STEPS.slice(1).filter((step, index) => {
      const previous = ONBOARDING_STEPS[index]!

      return previous.routeName === step.routeName && previous.demo !== step.demo
    })

    expect(disagreeing.map((step) => step.id)).toEqual([])
  })

  it('has exactly one interactive step, and it waits for the next step’s route', () => {
    const interactive = ONBOARDING_STEPS.map((step, index) => ({ step, index })).filter(
      ({ step }) => step.interactive,
    )

    expect(interactive).toHaveLength(1)
    const { step, index } = interactive[0]!
    expect(step.id).toBe('report-create')
    expect(step.interactive?.advanceOnRoute).toBe(ONBOARDING_STEPS[index + 1]!.routeName)
  })

  it('builds the pattern steps’ routes only once the pattern is known', () => {
    const detail = ONBOARDING_STEPS.find((step) => step.id === 'pattern-detail')!

    expect(detail.params?.({ patternSlug: null })).toBeNull()
    expect(detail.params?.({ patternSlug: 'two-pointers' })).toEqual({ pattern: 'two-pointers' })
  })
})
