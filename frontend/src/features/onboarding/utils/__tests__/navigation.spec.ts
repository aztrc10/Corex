import { describe, expect, it } from 'vitest'

import { ONBOARDING_STEPS } from '@/features/onboarding/steps'
import { decideNavigation } from '@/features/onboarding/utils/navigation'

const indexOf = (id: string) => ONBOARDING_STEPS.findIndex((step) => step.id === id)

const decide = (id: string, destination: string) =>
  decideNavigation(ONBOARDING_STEPS, indexOf(id), destination)

describe('decideNavigation', () => {
  it('stays put on the step’s own route', () => {
    expect(decide('schedule-day', 'schedule')).toEqual({ kind: 'stay' })
  })

  // The interactive step: "Registrar intento" navigates to the form, and the tour follows.
  it('advances from the "Registrar intento" step when the form opens', () => {
    expect(decide('report-create', 'reports.create')).toEqual({
      kind: 'goto',
      index: indexOf('report-form'),
    })
  })

  // The history step shares its route with the interactive one, so reaching the form from there
  // would skip the instruction to press the button.
  it('does not advance to the form from the history step', () => {
    expect(decide('history', 'reports.create')).toEqual({ kind: 'pause' })
  })

  it('follows the browser back to the last step of the previous route', () => {
    expect(decide('schedule-day', 'patterns.progress')).toEqual({
      kind: 'goto',
      index: indexOf('pattern-progress'),
    })
    expect(decide('report-form', 'reports')).toEqual({
      kind: 'goto',
      index: indexOf('report-create'),
    })
  })

  it('follows the browser forward into the next route’s first step', () => {
    expect(decide('pattern-progress', 'schedule')).toEqual({
      kind: 'goto',
      index: indexOf('schedule'),
    })
  })

  it('pauses on a route that is not next to the current step', () => {
    expect(decide('summary', 'roadmap')).toEqual({ kind: 'pause' })
    expect(decide('catalogue', 'reports')).toEqual({ kind: 'pause' })
  })

  it('pauses on a route that is not part of the tour at all', () => {
    expect(decide('catalogue', 'admin.dashboard')).toEqual({ kind: 'pause' })
  })
})
