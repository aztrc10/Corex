import { calendarDaysBetween, parseApiDate } from '@/shared/utils/date'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const TIER_NOTE: Record<number, string> = {
  1: 'Fundamentos',
  2: 'Estructuras',
  3: 'Avanzados',
  4: 'Competitivo',
}

/** What each tier is for, in one word. Unknown tiers simply get no note. */
export function tierNote(tier: number): string {
  return TIER_NOTE[tier] ?? ''
}

/**
 * The due date in the few characters a 196px pill or a phone row can spare: "Hoy", "Mañana",
 * "Ayer", "En 4 d", "Hace 2 d". Counted in calendar days in the viewer's time zone, so "Mañana"
 * means tomorrow's date rather than "in more than 24 hours".
 */
export function formatDueShort(due: string | null, now: Date): string {
  const date = parseApiDate(due)
  if (!date) return '—'

  const days = calendarDaysBetween(now, date)
  if (days === 0) return 'Hoy'
  if (days === 1) return 'Mañana'
  if (days === -1) return 'Ayer'

  return days > 0 ? `En ${days} d` : `Hace ${Math.abs(days)} d`
}

/**
 * The right-hand value of a pill or row: retention when there is a memory to measure, otherwise
 * why there is not. Blocked reads "—" on the board, where the column is tight, and "Bloq." on the
 * phone, where the row is wide enough to say it.
 */
export function metaLabel(node: RoadmapNode, blocked: boolean, blockedLabel = '—'): string {
  const retention = node.state?.retention
  if (retention !== null && retention !== undefined) return `${Math.round(retention * 100)}%`

  return blocked ? blockedLabel : 'Nueva'
}

export type NeighbourCounts = {
  prerequisites: number
  dependents: number
  /** Prerequisites the caller has not practiced yet — what actually blocks the pattern. */
  unmet: number
}

/**
 * The phone row's second line: the one thing worth knowing about this pattern right now. The board
 * has no room for it, which is why the row exists — it trades density for the same answer in words.
 */
export function subLabel(node: RoadmapNode, counts: NeighbourCounts, now: Date): string {
  if (node.state?.is_overdue) {
    return `Repaso vencido · ${formatDueShort(node.state.next_review_due, now).toLowerCase()}`
  }

  // Counts the unpracticed prerequisites, not all of them: "Requiere 1 sin practicar" on a pattern
  // with three prerequisites and one gap is the number that tells you what is left to do.
  if (counts.unmet > 0) return `Requiere ${counts.unmet} sin practicar`

  if (node.state === null) {
    return counts.prerequisites > 0 ? 'Listo para empezar' : 'Sin prerrequisitos'
  }

  const due = formatDueShort(node.state.next_review_due, now).toLowerCase()

  return counts.dependents > 0 ? `Repaso ${due} · abre ${counts.dependents}` : `Repaso ${due}`
}
