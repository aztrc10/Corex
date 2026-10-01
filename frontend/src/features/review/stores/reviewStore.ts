import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as reviewService from '@/features/review/services/reviewService'
import type { ReviewQueueItem } from '@/features/review/types/review'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/**
 * The guided review run. The queue is fetched once and walked client-side: the position is
 * session state, so reloading simply asks the API for a fresh queue.
 */
export const useReviewStore = defineStore('review', {
  state: () => ({
    items: [] as ReviewQueueItem[],
    today: '',
    status: 'idle' as Status,
    error: '',
    /** Position in the queue; equals `items.length` once the run is over. */
    index: 0,
    /** Patterns reported during this run, so the summary can count them. */
    completed: [] as number[],
  }),
  getters: {
    current: (state): ReviewQueueItem | null => state.items[state.index] ?? null,
    total: (state): number => state.items.length,
    remaining: (state): number => Math.max(0, state.items.length - state.index),
    isEmpty: (state): boolean => state.status === 'ok' && state.items.length === 0,
    isFinished: (state): boolean =>
      state.status === 'ok' && state.items.length > 0 && state.index >= state.items.length,
  },
  actions: {
    async load() {
      this.status = 'loading'
      this.error = ''
      try {
        const { data } = await reviewService.get()
        this.items = data.data?.items ?? []
        this.today = data.data?.today ?? ''
        this.index = 0
        this.completed = []
        this.status = 'ok'
      } catch (error) {
        this.error = normalizeApiError(error, 'No pudimos cargar tu cola de repaso.').detail
        this.status = 'error'
      }
    },

    /**
     * Move past the current step, whether it was reported or skipped, and past any later step whose
     * pattern was already reviewed in this run (an attempt can go under another step's pattern).
     * Showing it again would ask for a review FSRS no longer wants: that pattern is scheduled ahead.
     */
    advance() {
      if (this.index < this.items.length) {
        this.index += 1
      }
      while (
        this.index < this.items.length &&
        this.completed.includes(this.items[this.index]!.pattern.id)
      ) {
        this.index += 1
      }
    },

    /** Leave the current step for later: it is not counted as reviewed. */
    skip() {
      this.advance()
    },

    /**
     * Counts the pattern an attempt was recorded under as reviewed in this run, and moves past the
     * current step. That pattern is not always the step's own, and only one in the queue counts.
     */
    complete(patternId: number) {
      const queued = this.items.some((item) => item.pattern.id === patternId)
      if (queued && !this.completed.includes(patternId)) {
        this.completed.push(patternId)
      }
      this.advance()
    },
  },
})
