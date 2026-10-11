/**
 * Date helpers for API timestamps. The API sends ISO 8601 UTC strings; everything here is shown in
 * the browser's time zone. `timeZone` is only passed explicitly by tests.
 */

import { plural } from '@/shared/utils/format'

const MINUTE_MS = 60_000
const HOUR_MS = 3_600_000
const DAY_MS = 86_400_000

const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']

const MONTH_NAMES = [
  'enero',
  'febrero',
  'marzo',
  'abril',
  'mayo',
  'junio',
  'julio',
  'agosto',
  'septiembre',
  'octubre',
  'noviembre',
  'diciembre',
]

// Indexed like Date#getUTCDay: Sunday first.
const WEEKDAY_NAMES = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']

// ECMAScript only specifies millisecond precision; the API sends microseconds (`.000000Z`).
const SUB_MILLISECOND_FRACTION = /(\.\d{3})\d+/

interface LocalParts {
  year: number
  month: number
  day: number
  hour: number
  minute: number
}

const partFormatters = new Map<string, Intl.DateTimeFormat>()

function localParts(date: Date, timeZone?: string): LocalParts {
  const key = timeZone ?? ''
  let formatter = partFormatters.get(key)
  if (!formatter) {
    formatter = new Intl.DateTimeFormat('en-US', {
      timeZone,
      year: 'numeric',
      month: 'numeric',
      day: 'numeric',
      hour: 'numeric',
      minute: 'numeric',
      hourCycle: 'h23',
    })
    partFormatters.set(key, formatter)
  }

  const parts = formatter.formatToParts(date)
  const part = (type: Intl.DateTimeFormatPartTypes) =>
    Number(parts.find((item) => item.type === type)?.value ?? 0)

  return {
    year: part('year'),
    month: part('month'),
    day: part('day'),
    // Some engines still render midnight as "24" with hourCycle h23.
    hour: part('hour') % 24,
    minute: part('minute'),
  }
}

/** Parses an API timestamp; returns null when it is missing or invalid. */
export function parseApiDate(iso: string | null | undefined): Date | null {
  if (!iso) return null
  const date = new Date(iso.replace(SUB_MILLISECOND_FRACTION, '$1'))

  return Number.isNaN(date.getTime()) ? null : date
}

/** "14 sep" */
export function formatDayMonth(date: Date, timeZone?: string): string {
  const { day, month } = localParts(date, timeZone)

  return `${day} ${MONTHS[month - 1]}`
}

/** "2 sep 2026" */
export function formatDayMonthYear(date: Date, timeZone?: string): string {
  return `${formatDayMonth(date, timeZone)} ${localParts(date, timeZone).year}`
}

/** "22:05" */
export function formatTime(date: Date, timeZone?: string): string {
  const { hour, minute } = localParts(date, timeZone)

  return `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`
}

/** "septiembre 2026" */
export function formatMonthYear(date: Date, timeZone?: string): string {
  const { month, year } = localParts(date, timeZone)

  return `${MONTH_NAMES[month - 1]} ${year}`
}

/** "martes 15 sep" */
export function formatWeekdayDayMonth(date: Date, timeZone?: string): string {
  const { year, month, day } = localParts(date, timeZone)
  const weekday = new Date(Date.UTC(year, month - 1, day)).getUTCDay()

  return `${WEEKDAY_NAMES[weekday]} ${day} ${MONTHS[month - 1]}`
}

/** "14 sep · 22:05" */
export function formatDayMonthTime(date: Date, timeZone?: string): string {
  return `${formatDayMonth(date, timeZone)} · ${formatTime(date, timeZone)}`
}

/** Whole calendar days between two instants, counted in local dates (not 24-hour blocks). */
export function calendarDaysBetween(from: Date, to: Date, timeZone?: string): number {
  const a = localParts(from, timeZone)
  const b = localParts(to, timeZone)

  return Math.round(
    (Date.UTC(b.year, b.month - 1, b.day) - Date.UTC(a.year, a.month - 1, a.day)) / DAY_MS,
  )
}

/** The local calendar date of an instant, as `YYYY-MM-DD`. */
export function localDateString(date: Date, timeZone?: string): string {
  const { year, month, day } = localParts(date, timeZone)

  return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

/** The calendar date `days` after an instant's local date, as `YYYY-MM-DD`. */
export function localDateAfter(date: Date, days: number, timeZone?: string): string {
  const { year, month, day } = localParts(date, timeZone)

  return new Date(Date.UTC(year, month - 1, day + days)).toISOString().slice(0, 10)
}

/** Days from an instant's local date to a calendar date `YYYY-MM-DD`; negative once it is behind. */
export function daysUntilDate(date: string, now: Date, timeZone?: string): number {
  const [year, month, day] = date.split('-').map(Number) as [number, number, number]
  const today = localParts(now, timeZone)

  return Math.round(
    (Date.UTC(year, month - 1, day) - Date.UTC(today.year, today.month - 1, today.day)) / DAY_MS,
  )
}

/** "12 de noviembre" for a calendar date `YYYY-MM-DD`. */
export function formatCalendarDate(date: string): string {
  const [, month, day] = date.split('-').map(Number) as [number, number, number]

  return `${day} de ${MONTH_NAMES[month - 1]}`
}

export function isSameLocalDay(a: Date, b: Date, timeZone?: string): boolean {
  return calendarDaysBetween(a, b, timeZone) === 0
}

/** "Vencido", "en 5 min", "hoy · 22:05", "mañana" or "en 3 días". */
export function formatRelativeDue(due: Date, now: Date, timeZone?: string): string {
  const remaining = due.getTime() - now.getTime()
  if (remaining < 0) return 'Vencido'
  if (remaining < HOUR_MS) return `en ${Math.max(1, Math.floor(remaining / MINUTE_MS))} min`

  const days = calendarDaysBetween(now, due, timeZone)
  if (days === 0) return `hoy · ${formatTime(due, timeZone)}`
  if (days === 1) return 'mañana'

  return `en ${days} días`
}

/** "hoy · 22:05" when the date falls today, otherwise "17 sep". */
export function formatDueDate(due: Date, now: Date, timeZone?: string): string {
  return isSameLocalDay(now, due, timeZone)
    ? `hoy · ${formatTime(due, timeZone)}`
    : formatDayMonth(due, timeZone)
}

/** "hoy", "ayer" or "hace 3 días", counted in calendar days. */
export function formatAgo(date: Date, now: Date, timeZone?: string): string {
  const days = calendarDaysBetween(date, now, timeZone)
  if (days <= 0) return 'hoy'
  if (days === 1) return 'ayer'

  return `hace ${days} días`
}

/** "hace un momento", "hace 5 min" or "hace 2 horas" within a day, then `formatAgo`. */
export function formatTimeAgo(date: Date, now: Date, timeZone?: string): string {
  const elapsed = now.getTime() - date.getTime()
  if (elapsed < MINUTE_MS) return 'hace un momento'
  if (elapsed < HOUR_MS) return `hace ${Math.floor(elapsed / MINUTE_MS)} min`
  if (elapsed < DAY_MS) {
    const hours = Math.floor(elapsed / HOUR_MS)

    return `hace ${hours} ${plural(hours, 'hora', 'horas')}`
  }

  return formatAgo(date, now, timeZone)
}
