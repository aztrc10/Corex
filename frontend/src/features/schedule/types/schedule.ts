import type { Tone } from '@/shared/utils/tone'
import type { PatternStateName, PatternSummary } from 'types/memory'

/** One scheduled review, as `/user/schedule` sends it. */
export type ScheduleReview = {
  pattern: PatternSummary
  state: PatternStateName
  /** Exact instant, ISO UTC; only used to show the time. */
  next_review_due: string
  /** Calendar day of the review (`YYYY-MM-DD`) in the app's time zone. */
  due_date: string
  /** Recall probability right now; null while the state has no stability. */
  retention: number | null
  is_overdue: boolean
}

export type Schedule = {
  /** Today (`YYYY-MM-DD`) in the app's time zone: the calendar's "today". */
  today: string
  /** Started patterns with a review date, soonest first. */
  reviews: ScheduleReview[]
}

export type CalendarView = 'month' | 'agenda'

export type AgendaGroupKey = 'overdue' | 'today' | 'tomorrow' | 'week' | 'later'

export type AgendaGroup = {
  key: AgendaGroupKey
  title: string
  tone: Tone
  reviews: ScheduleReview[]
}
