import type { Schedule, ScheduleReview } from '@/features/schedule/types/schedule'
import type { PatternSummary } from 'types/memory'

// Negative ids: an example can never collide with a real pattern, as a key or anywhere else.
const PATTERNS: PatternSummary[] = [
  { id: -1, pattern_name: 'Two Pointers', slug: 'two-pointers', tier: 1 },
  { id: -2, pattern_name: 'Sliding Window', slug: 'sliding-window', tier: 1 },
  { id: -3, pattern_name: 'Binary Search', slug: 'binary-search', tier: 1 },
  { id: -4, pattern_name: 'Prefix Sum', slug: 'prefix-sum', tier: 2 },
  { id: -5, pattern_name: 'Merge Intervals', slug: 'merge-intervals', tier: 2 },
]

/** `YYYY-MM-DD` shifted by whole days, computed in UTC like the calendar itself. */
function shiftDay(day: string, days: number): string {
  const date = new Date(`${day}T00:00:00.000Z`)
  date.setUTCDate(date.getUTCDate() + days)

  return date.toISOString().slice(0, 10)
}

/** Today in the viewer's time zone, for when the API has not answered yet. */
export function localDay(date = new Date()): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

/**
 * Five reviews around `today`: one overdue, one due today, three later this week. Enough for the
 * month grid, the summary cards and the day panel to render for real — and for today's cell to
 * carry the "vencido" chip step 8 explains.
 */
export function scheduleDemo(today: string): Schedule {
  const plan: { offset: number; retention: number }[] = [
    { offset: -2, retention: 0.84 },
    { offset: 0, retention: 0.9 },
    { offset: 2, retention: 0.93 },
    { offset: 4, retention: 0.95 },
    { offset: 6, retention: 0.97 },
  ]

  const reviews: ScheduleReview[] = plan.map(({ offset, retention }, index) => {
    const dueDate = shiftDay(today, offset)

    return {
      pattern: PATTERNS[index]!,
      state: 'review',
      next_review_due: `${dueDate}T15:00:00.000000Z`,
      due_date: dueDate,
      retention,
      is_overdue: offset < 0,
    }
  })

  return { today, reviews }
}
