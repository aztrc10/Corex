import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { DESIRED_RETENTION } from '@/shared/utils/memory'
import * as patternService from '@/features/patterns/services/patternService'
import type {
  PatternAttempt,
  PatternDetail,
  PatternProgress,
} from '@/features/patterns/types/patterns'
import type { PatternState } from 'types/memory'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** One pattern: its catalog detail, the user's progress on it and their latest attempts. */
export const usePatternDetailStore = defineStore('patternDetail', {
  state: () => ({
    /** The id or slug the loaded data belongs to. */
    key: '',
    status: 'idle' as Status,
    detail: null as PatternDetail | null,
    progress: null as PatternProgress | null,
    notFound: false,
    error: '',
    attempts: [] as PatternAttempt[],
    attemptsTotal: 0,
    attemptsStatus: 'idle' as Status,
    attemptsError: '',
  }),
  getters: {
    /** Data for the requested pattern is on screen, even while a reload is running. */
    isLoaded: (state) => (pattern: string) =>
      state.key === pattern && state.detail !== null && state.progress !== null,
    /** The user's memory of the pattern; null until they practice it. */
    memory: (state): PatternState | null => state.progress?.state ?? null,
    /** Retention the scheduler aims for, as the API reports it. */
    target: (state): number => state.progress?.curve?.desired_retention ?? DESIRED_RETENTION,
  },
  actions: {
    async load(pattern: string) {
      // Switching between detail and progress of the same pattern keeps its data while it refreshes.
      if (this.key !== pattern) {
        this.detail = null
        this.progress = null
        this.attempts = []
        this.attemptsTotal = 0
        this.attemptsStatus = 'idle'
      }
      this.key = pattern
      this.status = 'loading'
      this.notFound = false
      this.error = ''
      try {
        const [detail, progress] = await Promise.all([
          patternService.show(pattern),
          patternService.progress(pattern),
        ])
        // The user already moved to another pattern: this answer is stale.
        if (this.key !== pattern) return
        this.detail = detail.data.data ?? null
        this.progress = progress.data.data ?? null
        this.status = 'ok'
      } catch (error) {
        if (this.key !== pattern) return
        const normalized = normalizeApiError(error, 'No pudimos cargar este patrón.')
        this.notFound = normalized.status === 404
        this.error = normalized.detail
        this.detail = null
        this.progress = null
        this.status = 'error'

        return
      }

      if (this.detail) await this.loadAttempts(this.detail.id)
    },

    /** Its own status: a failure here only affects the attempts block. */
    async loadAttempts(patternId: number) {
      this.attemptsStatus = 'loading'
      this.attemptsError = ''
      try {
        const { data } = await patternService.listAttempts(patternId)
        if (this.detail?.id !== patternId) return
        this.attempts = data.data ?? []
        this.attemptsTotal = Number(data.meta?.total ?? this.attempts.length)
        this.attemptsStatus = 'ok'
      } catch (error) {
        if (this.detail?.id !== patternId) return
        this.attemptsError = normalizeApiError(error, 'No pudimos cargar tus intentos.').detail
        this.attemptsStatus = 'error'
      }
    },
  },
})
