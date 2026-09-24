import type { EventInput } from '@fullcalendar/core'

import { formatAgo, formatTime, parseApiDate } from '@/shared/utils/date'
import { capitalize } from '@/shared/utils/format'
import { dueTone, type Tone } from '@/shared/utils/tone'
import type {
  AgendaGroup,
  AgendaGroupKey,
  ScheduleReview,
} from '@/features/schedule/types/schedule'

// Every date here is a calendar day string (`YYYY-MM-DD`) in the app's time zone. Working on
// UTC midnights keeps the browser's own time zone from ever moving a review to another day.

const DAY_MS = 86_400_000
const WEEK_DAYS = 7

function utcTime(iso: string): number {
  const [year, month, day] = iso.split('-').map(Number)

  return Date.UTC(year!, month! - 1, day!)
}

/** Whole days from `from` to `to`; negative when `to` is earlier. */
export function daysBetween(from: string, to: string): number {
  return Math.round((utcTime(to) - utcTime(from)) / DAY_MS)
}

/** The day as a Date at UTC noon, to format it with `timeZone: 'UTC'`. */
export function toDate(iso: string): Date {
  return new Date(utcTime(iso) + DAY_MS / 2)
}

export function isSameMonth(a: string, b: string): boolean {
  return a.slice(0, 7) === b.slice(0, 7)
}

/** Overdue reviews are red, today's amber and upcoming ones blue. */
export function reviewTone(review: ScheduleReview, today: string): Tone {
  return dueTone(review.is_overdue, review.due_date === today)
}

/** The reviews as FullCalendar all-day events: the only place the API meets the library. */
export function toCalendarEvents(reviews: ScheduleReview[], today: string): EventInput[] {
  return reviews.map((review) => ({
    id: String(review.pattern.id),
    title: review.pattern.pattern_name,
    start: review.due_date,
    allDay: true,
    extendedProps: { review, tone: reviewTone(review, today) },
  }))
}

const AGENDA: { key: AgendaGroupKey; title: string; tone: Tone }[] = [
  { key: 'overdue', title: 'Vencidos', tone: 'danger' },
  { key: 'today', title: 'Hoy', tone: 'warning' },
  { key: 'tomorrow', title: 'Mañana', tone: 'telemetry' },
  { key: 'week', title: 'Esta semana', tone: 'telemetry' },
  { key: 'later', title: 'Más adelante', tone: 'telemetry' },
]

function agendaKey(review: ScheduleReview, today: string): AgendaGroupKey {
  if (review.is_overdue) return 'overdue'
  const days = daysBetween(today, review.due_date)
  if (days <= 0) return 'today'
  if (days === 1) return 'tomorrow'

  return days <= WEEK_DAYS ? 'week' : 'later'
}

/** Reviews grouped by how soon they fall, in reading order; empty groups are left out. */
export function agendaGroups(reviews: ScheduleReview[], today: string): AgendaGroup[] {
  return AGENDA.map((group) => ({
    ...group,
    reviews: reviews.filter((review) => agendaKey(review, today) === group.key),
  })).filter((group) => group.reviews.length > 0)
}

/** The review's local time ("10:00"), or '' when the instant is missing. */
export function reviewTime(review: ScheduleReview): string {
  const due = parseApiDate(review.next_review_due)

  return due ? formatTime(due) : ''
}

/** When the review falls, in a couple of words: "Venció hace 2 días", "Hoy · 10:00", "En 6 días". */
export function dueLabel(review: ScheduleReview, today: string): string {
  if (review.is_overdue) {
    return capitalize(`venció ${formatAgo(toDate(review.due_date), toDate(today), 'UTC')}`)
  }

  const days = daysBetween(today, review.due_date)
  if (days <= 0) {
    const time = reviewTime(review)

    return time ? `Hoy · ${time}` : 'Hoy'
  }

  return days === 1 ? 'Mañana' : `En ${days} días`
}

/** Upcoming (not overdue) reviews between `from` and `to` days after today, both included. */
export function upcoming(reviews: ScheduleReview[], today: string, from: number, to: number) {
  return reviews.filter((review) => {
    if (review.is_overdue) return false
    const days = daysBetween(today, review.due_date)

    return days >= from && days <= to
  })
}

export type ScheduleSplit = {
  /** Reviews by calendar day (`due_date`). */
  byDate: Map<string, ScheduleReview[]>
  /** Soonest first, like the API sends them, so the first one is the oldest. */
  overdue: ScheduleReview[]
  dueToday: ScheduleReview[]
  nextWeek: ScheduleReview[]
}

/**
 * Everything the calendar screen reads from a schedule, derived in one place. Pure on purpose:
 * the page runs it on the store's schedule, and on the example the tour shows, through the very
 * same rules.
 */
export function splitSchedule(reviews: ScheduleReview[], today: string): ScheduleSplit {
  const byDate = new Map<string, ScheduleReview[]>()
  for (const review of reviews) {
    const day = byDate.get(review.due_date) ?? []
    day.push(review)
    byDate.set(review.due_date, day)
  }

  return {
    byDate,
    overdue: reviews.filter((review) => review.is_overdue),
    dueToday: upcoming(reviews, today, 0, 0),
    nextWeek: upcoming(reviews, today, 1, 7),
  }
}

/** The day with the most reviews and how many; null for an empty list. */
export function busiestDay(reviews: ScheduleReview[]): { date: string; count: number } | null {
  const counts = new Map<string, number>()
  for (const review of reviews) counts.set(review.due_date, (counts.get(review.due_date) ?? 0) + 1)

  let busiest: { date: string; count: number } | null = null
  for (const [date, count] of counts) {
    if (!busiest || count > busiest.count) busiest = { date, count }
  }

  return busiest
}
