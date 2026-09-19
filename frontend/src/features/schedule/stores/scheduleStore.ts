import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as scheduleService from '@/features/schedule/services/scheduleService'
import type { Schedule, ScheduleReview } from '@/features/schedule/types/schedule'
import { upcoming } from '@/features/schedule/utils/calendar'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** Grows with every request: a response that is no longer the latest one is dropped. */
let latestRequest = 0

/** The user's scheduled reviews, for the calendar and the agenda. */
export const useScheduleStore = defineStore('schedule', {
  state: () => ({
    status: 'idle' as Status,
    schedule: null as Schedule | null,
    error: '',
  }),
  getters: {
    today: (state): string => state.schedule?.today ?? '',
    reviews: (state): ScheduleReview[] => state.schedule?.reviews ?? [],
    /** Reviews by calendar day (`due_date`). */
    byDate(): Map<string, ScheduleReview[]> {
      const days = new Map<string, ScheduleReview[]>()
      for (const review of this.reviews) {
        const day = days.get(review.due_date) ?? []
        day.push(review)
        days.set(review.due_date, day)
      }

      return days
    },
    /** Soonest first, like the API sends them, so the first one is the oldest. */
    overdue(): ScheduleReview[] {
      return this.reviews.filter((review) => review.is_overdue)
    },
    dueToday(): ScheduleReview[] {
      return upcoming(this.reviews, this.today, 0, 0)
    },
    nextWeek(): ScheduleReview[] {
      return upcoming(this.reviews, this.today, 1, 7)
    },
    isEmpty(): boolean {
      return this.status === 'ok' && this.reviews.length === 0
    },
  },
  actions: {
    async load() {
      const request = ++latestRequest
      this.status = 'loading'
      this.error = ''
      try {
        const { data } = await scheduleService.get()
        if (request !== latestRequest) return
        this.schedule = data.data ?? null
        this.status = 'ok'
      } catch (error) {
        if (request !== latestRequest) return
        this.error = normalizeApiError(error, 'No pudimos cargar tu calendario.').detail
        this.status = 'error'
      }
    },
  },
})
