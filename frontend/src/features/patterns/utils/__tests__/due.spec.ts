import { describe, expect, it } from 'vitest'

import { parseApiDate } from '@/shared/utils/date'
import { dueHeadline, dueInfo } from '@/features/patterns/utils/due'
import type { PatternState } from 'types/memory'

const TZ = 'America/Mexico_City'
const now = parseApiDate('2026-09-16T16:00:00Z')!

const state = (next_review_due: string | null) => ({ next_review_due }) as PatternState

describe('dueInfo', () => {
  it('describes an overdue review by how long ago it was due', () => {
    expect(dueInfo(state('2026-09-14T16:00:00Z'), now, TZ)).toEqual({
      relative: 'vencido hace 2 días',
      date: '14 sep',
      overdue: true,
    })
  })

  it('describes an upcoming review relative to today', () => {
    expect(dueInfo(state('2026-09-19T16:00:00Z'), now, TZ)).toEqual({
      relative: 'en 3 días',
      date: '19 sep',
      overdue: false,
    })
  })

  it('marks a pattern the user never practiced', () => {
    expect(dueInfo(null, now, TZ)).toEqual({ relative: 'Sin practicar', date: '—', overdue: false })
  })
})

describe('dueHeadline', () => {
  it('says when the review falls in a couple of words', () => {
    expect(dueHeadline(parseApiDate('2026-09-15T16:00:00Z')!, now, TZ)).toBe('Venció ayer')
    expect(dueHeadline(parseApiDate('2026-09-16T23:00:00Z')!, now, TZ)).toBe('Hoy')
    expect(dueHeadline(parseApiDate('2026-09-17T16:00:00Z')!, now, TZ)).toBe('Mañana')
    expect(dueHeadline(parseApiDate('2026-10-12T16:00:00Z')!, now, TZ)).toBe('En 26 días')
  })
})
