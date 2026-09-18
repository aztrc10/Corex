import {
  calendarDaysBetween,
  formatAgo,
  formatDayMonth,
  formatRelativeDue,
  parseApiDate,
} from '@/shared/utils/date'
import { capitalize } from '@/shared/utils/format'
import type { PatternState } from 'types/memory'

export type DueInfo = {
  /** "vencido hace 2 días", "mañana", "en 3 días" or "Sin practicar". */
  relative: string
  /** "20 sep", or "—" without a scheduled review. */
  date: string
  overdue: boolean
}

export function dueInfo(state: PatternState | null, now: Date, timeZone?: string): DueInfo {
  if (!state) return { relative: 'Sin practicar', date: '—', overdue: false }

  const due = parseApiDate(state.next_review_due)
  if (!due) return { relative: 'Sin fecha', date: '—', overdue: false }

  const date = formatDayMonth(due, timeZone)
  if (due.getTime() < now.getTime()) {
    return { relative: `vencido ${formatAgo(due, now, timeZone)}`, date, overdue: true }
  }

  return { relative: formatRelativeDue(due, now, timeZone), date, overdue: false }
}

/** "Venció ayer", "Hoy", "Mañana" or "En 26 días": when the review falls, in a couple of words. */
export function dueHeadline(due: Date, now: Date, timeZone?: string): string {
  if (due.getTime() < now.getTime()) return capitalize(`venció ${formatAgo(due, now, timeZone)}`)

  const days = calendarDaysBetween(now, due, timeZone)
  if (days === 0) return 'Hoy'
  if (days === 1) return 'Mañana'

  return `En ${days} días`
}
