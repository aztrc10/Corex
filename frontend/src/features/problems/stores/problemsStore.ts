import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { isKnownEmpty, queryKey } from '@/shared/utils/query'
import * as problemService from '@/features/problems/services/problemService'
import type { ProblemListParams } from '@/features/problems/services/problemService'
import type { CatalogProblem, ProblemFilters } from '@/features/problems/types/problems'
import type { PaginationMeta, ValidationErrors } from 'types/api'
import type { PatternSummary } from 'types/memory'

type Status = 'idle' | 'loading' | 'ok' | 'error'

const emptyFilters = (): ProblemFilters => ({
  problem_name: '',
  difficulty: '',
  platform: '',
  pattern: '',
  page: 1,
})

/** Only the filters the user actually set reach the API. */
function toParams(filters: ProblemFilters): ProblemListParams {
  return {
    problem_name: filters.problem_name || undefined,
    difficulty: filters.difficulty || undefined,
    platform: filters.platform || undefined,
    pattern: filters.pattern || undefined,
    page: filters.page,
  }
}

/** Grows with every list request: a response that is no longer the latest one is dropped. */
let latestRequest = 0

/** The problem catalog: the filtered list and the pattern filter options. */
export const useProblemsStore = defineStore('problems', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as CatalogProblem[],
    meta: null as PaginationMeta | null,
    error: '',
    fieldErrors: {} as ValidationErrors,
    answeredFor: null as string | null,
    filters: emptyFilters(),
    patternOptions: [] as PatternSummary[],
  }),
  getters: {
    isEmpty: (state): boolean => isKnownEmpty(state, queryKey(toParams(state.filters))),
    hasFilters: (state): boolean =>
      Boolean(
        state.filters.problem_name ||
        state.filters.difficulty ||
        state.filters.platform ||
        state.filters.pattern,
      ),
  },
  actions: {
    async load() {
      const request = ++latestRequest
      this.status = 'loading'
      this.error = ''
      this.fieldErrors = {}
      const params = toParams(this.filters)
      try {
        const { data } = await problemService.list(params)
        if (request !== latestRequest) return
        this.items = data.data ?? []
        this.meta = (data.meta as unknown as PaginationMeta) ?? null
        this.answeredFor = queryKey(params)
        this.status = 'ok'
      } catch (error) {
        if (request !== latestRequest) return
        const normalized = normalizeApiError(error, 'No pudimos cargar los problemas.')
        if (normalized.status === 422) {
          // An invalid filter is reported above the list; the last results stay on screen.
          this.fieldErrors = normalized.fields
          this.status = 'ok'

          return
        }
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    setFilters(partial: Partial<ProblemFilters>) {
      // Any change other than the page itself goes back to page 1.
      const resetPage = partial.page === undefined
      this.filters = { ...this.filters, ...partial, ...(resetPage ? { page: 1 } : {}) }

      return this.load()
    },

    clearFilters() {
      return this.setFilters({ problem_name: '', difficulty: '', platform: '', pattern: '' })
    },

    /** Patterns for the filter, fetched once. */
    async loadPatternOptions() {
      if (this.patternOptions.length > 0) return

      try {
        const { data } = await problemService.listPatterns()
        this.patternOptions = data.data ?? []
      } catch {
        // A failed filter must not break the page it lives on.
        this.patternOptions = []
      }
    },
  },
})
