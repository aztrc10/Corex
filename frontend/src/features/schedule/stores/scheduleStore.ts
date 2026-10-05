import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as scheduleService from '@/features/schedule/services/scheduleService'
import type { Schedule, ScheduleReview } from '@/features/schedule/types/schedule'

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
    /** Read from the last answer, not the request: a reload keeps the known empty state on screen. */
    isEmpty(): boolean {
      return this.schedule !== null && this.reviews.length === 0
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
