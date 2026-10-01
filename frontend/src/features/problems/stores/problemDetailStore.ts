import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as problemService from '@/features/problems/services/problemService'
import type { CatalogProblem } from '@/features/problems/types/problems'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** One catalog problem: what it is, its description and its patterns. */
export const useProblemDetailStore = defineStore('problemDetail', {
  state: () => ({
    /** The id or slug the loaded problem belongs to. */
    key: '',
    status: 'idle' as Status,
    problem: null as CatalogProblem | null,
    notFound: false,
    error: '',
  }),
  getters: {
    /** The requested problem is on screen, even while a reload is running. */
    isLoaded: (state) => (problem: string) => state.key === problem && state.problem !== null,
  },
  actions: {
    async load(problem: string) {
      if (this.key !== problem) this.problem = null
      this.key = problem
      this.status = 'loading'
      this.notFound = false
      this.error = ''
      try {
        const { data } = await problemService.show(problem)
        // The user already moved to another problem: this answer is stale.
        if (this.key !== problem) return
        this.problem = data.data ?? null
        this.status = 'ok'
      } catch (error) {
        if (this.key !== problem) return
        const normalized = normalizeApiError(error, 'No pudimos cargar este problema.')
        this.notFound = normalized.status === 404
        this.error = normalized.detail
        this.problem = null
        this.status = 'error'
      }
    },
  },
})
