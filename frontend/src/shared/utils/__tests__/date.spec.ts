import { describe, expect, it } from 'vitest'

import {
  calendarDaysBetween,
  daysUntilDate,
  formatAgo,
  formatCalendarDate,
  formatDayMonth,
  formatDayMonthTime,
  formatDayMonthYear,
  formatDueDate,
  formatMonthYear,
  formatRelativeDue,
  formatTime,
  formatTimeAgo,
  formatWeekdayDayMonth,
  localDateAfter,
  localDateString,
  parseApiDate,
} from '@/shared/utils/date'

const TZ = 'America/Mexico_City'

function at(iso: string): Date {
  return parseApiDate(iso)!
}

describe('parseApiDate', () => {
  it('parses API timestamps with microsecond precision as UTC', () => {
    expect(parseApiDate('2026-09-15T04:00:29.000000Z')?.toISOString()).toBe(
      '2026-09-15T04:00:29.000Z',
    )
    expect(parseApiDate('2026-09-15T04:00:29Z')?.toISOString()).toBe('2026-09-15T04:00:29.000Z')
  })

  it('returns null for missing or invalid values', () => {
    expect(parseApiDate(null)).toBeNull()
    expect(parseApiDate(undefined)).toBeNull()
    expect(parseApiDate('')).toBeNull()
    expect(parseApiDate('not-a-date')).toBeNull()
  })
})

describe('formatters', () => {
  it('shows a UTC timestamp in the local time zone', () => {
    const lastReview = at('2026-09-15T04:00:29.000000Z')

    expect(formatDayMonth(lastReview, TZ)).toBe('14 sep')
    expect(formatTime(lastReview, TZ)).toBe('22:00')
    expect(formatDayMonthTime(lastReview, TZ)).toBe('14 sep · 22:00')
    expect(formatDayMonthYear(lastReview, TZ)).toBe('14 sep 2026')
  })

  it('counts calendar days in local dates, not 24-hour blocks', () => {
    const lateEvening = at('2026-09-15T05:30:00Z') // 14 sep 23:30
    const earlyMorning = at('2026-09-15T06:30:00Z') // 15 sep 00:30

    expect(calendarDaysBetween(lateEvening, earlyMorning, TZ)).toBe(1)
  })
})

describe('formatRelativeDue', () => {
  const now = at('2026-09-15T04:00:29.000000Z') // 14 sep 22:00

  it('counts minutes for a learning step that is minutes away', () => {
    expect(formatRelativeDue(at('2026-09-15T04:05:59.000000Z'), now, TZ)).toBe('en 5 min')
  })

  it('shows the time when the review is later today', () => {
    expect(formatRelativeDue(at('2026-09-15T05:30:00Z'), now, TZ)).toBe('hoy · 23:30')
  })

  it('says tomorrow across local midnight', () => {
    expect(formatRelativeDue(at('2026-09-15T06:30:00Z'), now, TZ)).toBe('mañana')
  })

  it('counts calendar days for later reviews', () => {
    const reportedAt = at('2026-09-15T03:54:00Z') // 14 sep 21:54
    const due = at('2026-09-17T20:00:00Z') // 17 sep 14:00

    expect(formatRelativeDue(due, reportedAt, TZ)).toBe('en 3 días')
  })

  it('flags reviews already past', () => {
    expect(formatRelativeDue(at('2026-09-15T03:59:00Z'), now, TZ)).toBe('Vencido')
  })
})

describe('formatDueDate', () => {
  const now = at('2026-09-15T04:00:29Z')

  it('adds the time when the date is today', () => {
    expect(formatDueDate(at('2026-09-15T04:05:59Z'), now, TZ)).toBe('hoy · 22:05')
  })

  it('shows only the date otherwise', () => {
    expect(formatDueDate(at('2026-09-17T20:00:00Z'), now, TZ)).toBe('17 sep')
  })
})

describe('formatAgo', () => {
  const now = at('2026-09-16T16:00:00Z')

  it('counts calendar days back from today', () => {
    expect(formatAgo(at('2026-09-16T08:00:00Z'), now, TZ)).toBe('hoy')
    expect(formatAgo(at('2026-09-15T16:00:00Z'), now, TZ)).toBe('ayer')
    expect(formatAgo(at('2026-09-08T16:00:00Z'), now, TZ)).toBe('hace 8 días')
  })
})

describe('formatTimeAgo', () => {
  const now = at('2026-09-16T16:00:00Z')

  it('counts minutes and hours within the last day', () => {
    expect(formatTimeAgo(at('2026-09-16T15:59:30Z'), now, TZ)).toBe('hace un momento')
    expect(formatTimeAgo(at('2026-09-16T15:55:00Z'), now, TZ)).toBe('hace 5 min')
    expect(formatTimeAgo(at('2026-09-16T15:00:00Z'), now, TZ)).toBe('hace 1 hora')
    expect(formatTimeAgo(at('2026-09-16T13:30:00Z'), now, TZ)).toBe('hace 2 horas')
  })

  it('counts calendar days once a full day has passed', () => {
    expect(formatTimeAgo(at('2026-09-15T15:00:00Z'), now, TZ)).toBe('ayer')
  })
})

describe('long date formatters', () => {
  it('names the month and the weekday in Spanish', () => {
    const date = at('2026-09-15T18:00:00Z')

    expect(formatMonthYear(date, TZ)).toBe('septiembre 2026')
    expect(formatWeekdayDayMonth(date, TZ)).toBe('martes 15 sep')
  })
})

describe('calendar dates', () => {
  // 02:00 UTC on the 9th is still the 8th in Mexico City.
  const lateEvening = at('2026-10-09T02:00:00Z')

  it('reads the local calendar date of an instant, and the dates after it', () => {
    expect(localDateString(lateEvening, TZ)).toBe('2026-10-08')
    expect(localDateAfter(lateEvening, 1, TZ)).toBe('2026-10-09')
    expect(localDateAfter(at('2026-12-31T18:00:00Z'), 1, TZ)).toBe('2027-01-01')
  })

  it('counts the days to a calendar date from the local today', () => {
    expect(daysUntilDate('2026-10-20', lateEvening, TZ)).toBe(12)
    expect(daysUntilDate('2026-10-08', lateEvening, TZ)).toBe(0)
    expect(daysUntilDate('2026-10-01', lateEvening, TZ)).toBe(-7)
  })

  it('names a calendar date in words', () => {
    expect(formatCalendarDate('2026-11-12')).toBe('12 de noviembre')
  })
})
