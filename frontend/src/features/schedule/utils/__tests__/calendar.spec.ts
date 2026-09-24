import { describe, expect, it } from 'vitest'

import {
  agendaGroups,
  busiestDay,
  daysBetween,
  dueLabel,
  isSameMonth,
  reviewTime,
  reviewTone,
  splitSchedule,
  toCalendarEvents,
  upcoming,
} from '@/features/schedule/utils/calendar'
import type { ScheduleReview } from '@/features/schedule/types/schedule'

const TODAY = '2026-09-15'

function review(id: number, due_date: string, is_overdue = false): ScheduleReview {
  return {
    pattern: { id, pattern_name: `Pattern ${id}`, slug: `pattern-${id}`, tier: 1 },
    state: 'review',
    next_review_due: `${due_date}T16:00:00.000000Z`,
    due_date,
    retention: 0.9,
    is_overdue,
  }
}

describe('daysBetween', () => {
  it('counts calendar days across months and years', () => {
    expect(daysBetween('2026-09-30', '2026-10-01')).toBe(1)
    expect(daysBetween('2026-12-31', '2027-01-02')).toBe(2)
    expect(daysBetween(TODAY, '2026-09-11')).toBe(-4)
  })
})

describe('isSameMonth', () => {
  it('compares the year and the month', () => {
    expect(isSameMonth('2026-09-01', '2026-09-30')).toBe(true)
    expect(isSameMonth('2026-09-30', '2026-10-01')).toBe(false)
  })
})

describe('reviewTone', () => {
  it('colors overdue, today and upcoming reviews', () => {
    expect(reviewTone(review(1, '2026-09-13', true), TODAY)).toBe('danger')
    expect(reviewTone(review(2, TODAY, true), TODAY)).toBe('danger')
    expect(reviewTone(review(3, TODAY), TODAY)).toBe('warning')
    expect(reviewTone(review(4, '2026-09-20'), TODAY)).toBe('telemetry')
  })
})

describe('toCalendarEvents', () => {
  it('puts each review as an all-day event on its due date', () => {
    const [event] = toCalendarEvents([review(7, '2026-09-20')], TODAY)

    expect(event).toMatchObject({
      id: '7',
      title: 'Pattern 7',
      start: '2026-09-20',
      allDay: true,
      extendedProps: { tone: 'telemetry' },
    })
  })
})

describe('agendaGroups', () => {
  it('groups reviews by how soon they fall and leaves empty groups out', () => {
    const groups = agendaGroups(
      [
        review(1, '2026-09-13', true),
        review(2, TODAY, true),
        review(3, TODAY),
        review(4, '2026-09-16'),
        review(5, '2026-09-22'),
        review(6, '2026-10-05'),
      ],
      TODAY,
    )

    expect(
      groups.map((group) => [group.key, group.reviews.map((item) => item.pattern.id)]),
    ).toEqual([
      ['overdue', [1, 2]],
      ['today', [3]],
      ['tomorrow', [4]],
      ['week', [5]],
      ['later', [6]],
    ])
  })

  it('omits groups without reviews', () => {
    expect(agendaGroups([review(1, '2026-10-05')], TODAY).map((group) => group.key)).toEqual([
      'later',
    ])
  })
})

describe('upcoming and busiestDay', () => {
  it('finds the busiest of the upcoming days', () => {
    const next = upcoming(
      [review(1, TODAY), review(2, '2026-09-21'), review(3, '2026-09-21'), review(4, '2026-10-05')],
      TODAY,
      1,
      7,
    )

    expect(next.map((item) => item.pattern.id)).toEqual([2, 3])
    expect(busiestDay(next)).toEqual({ date: '2026-09-21', count: 2 })
    expect(busiestDay([])).toBeNull()
  })
})

describe('reviewTime', () => {
  it('formats the time of the review, or nothing without a valid instant', () => {
    expect(reviewTime(review(1, TODAY))).toMatch(/^\d{2}:\d{2}$/)
    expect(reviewTime({ ...review(2, TODAY), next_review_due: '' })).toBe('')
  })
})

describe('dueLabel', () => {
  it('says when each review falls', () => {
    expect(dueLabel(review(1, '2026-09-13', true), TODAY)).toBe('Venció hace 2 días')
    expect(dueLabel(review(2, '2026-09-14', true), TODAY)).toBe('Venció ayer')
    expect(dueLabel(review(3, TODAY), TODAY)).toMatch(/^Hoy · \d{2}:\d{2}$/)
    expect(dueLabel(review(4, '2026-09-16'), TODAY)).toBe('Mañana')
    expect(dueLabel(review(5, '2026-09-21'), TODAY)).toBe('En 6 días')
  })
})

// Moved here from the store spec: the rules now live in one pure function, shared by the store's
// schedule and the example the onboarding tour shows.
describe('splitSchedule', () => {
  const ids = (reviews: { pattern: { id: number } }[]) => reviews.map((item) => item.pattern.id)

  it('groups the reviews by calendar day', () => {
    const { byDate } = splitSchedule(
      [review(1, '2026-09-20'), review(2, '2026-09-20'), review(3, '2026-09-21')],
      TODAY,
    )

    expect(ids(byDate.get('2026-09-20') ?? [])).toEqual([1, 2])
    expect(ids(byDate.get('2026-09-21') ?? [])).toEqual([3])
  })

  it('splits the reviews into overdue, today and the next seven days', () => {
    const split = splitSchedule(
      [
        review(1, '2026-09-13', true),
        review(2, '2026-09-15', true),
        review(3, '2026-09-15'),
        review(4, '2026-09-16'),
        review(5, '2026-09-22'),
        review(6, '2026-09-23'),
      ],
      TODAY,
    )

    expect(ids(split.overdue)).toEqual([1, 2])
    expect(ids(split.dueToday)).toEqual([3])
    expect(ids(split.nextWeek)).toEqual([4, 5])
  })
})
