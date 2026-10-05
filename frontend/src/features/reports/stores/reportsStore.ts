import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { isKnownEmpty, queryKey } from '@/shared/utils/query'
import * as problemService from '@/features/problems/services/problemService'
import * as reportService from '@/features/reports/services/reportService'
import type { ReportListParams } from '@/features/reports/services/reportService'
import type { ReportFilters, ReportItem } from '@/features/reports/types/reports'
import type { Id, PaginationMeta, ValidationErrors } from 'types/api'
import type { PatternSummary } from 'types/memory'

type Status = 'idle' | 'loading' | 'ok' | 'error'

const emptyFilters = (): ReportFilters => ({
  from: '',
  to: '',
  pattern_id: '',
  result: '',
  order: 'latest',
  page: 1,
})

/** Only the filters the user actually set reach the API; `latest` is its default order. */
function toParams(filters: ReportFilters): ReportListParams {
  return {
    from: filters.from || undefined,
    to: filters.to || undefined,
    pattern_id: filters.pattern_id || undefined,
    result: filters.result || undefined,
    order: filters.order === 'latest' ? undefined : filters.order,
    page: filters.page,
  }
}

/** The user's attempt history and the detail of one attempt. */
export const useReportsStore = defineStore('reports', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as ReportItem[],
    meta: null as PaginationMeta | null,
    error: '',
    /** Validation errors of the filters themselves, e.g. an end date before the start date. */
    fieldErrors: {} as ValidationErrors,
    answeredFor: null as string | null,
    filters: emptyFilters(),
    patternOptions: [] as PatternSummary[],
    detail: null as ReportItem | null,
    detailStatus: 'idle' as Status,
    detailError: '',
    notFound: false,
  }),
  getters: {
    isEmpty: (state): boolean => isKnownEmpty(state, queryKey(toParams(state.filters))),
    hasFilters: (state): boolean =>
      Boolean(
        state.filters.from || state.filters.to || state.filters.pattern_id || state.filters.result,
      ),
  },
  actions: {
    async load() {
      this.status = 'loading'
      this.error = ''
      this.fieldErrors = {}
      const params = toParams(this.filters)
      try {
        const { data } = await reportService.list(params)
        this.items = data.data ?? []
        this.meta = (data.meta as unknown as PaginationMeta) ?? null
        this.answeredFor = queryKey(params)
        this.status = 'ok'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No pudimos cargar tu historial.')
        if (normalized.status === 422) {
          // An invalid filter is shown next to its field; the last results stay on screen.
          this.fieldErrors = normalized.fields
          this.status = 'ok'

          return
        }
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    setFilters(partial: Partial<ReportFilters>) {
      // Any change other than the page itself goes back to page 1.
      const resetPage = partial.page === undefined
      this.filters = { ...this.filters, ...partial, ...(resetPage ? { page: 1 } : {}) }

      return this.load()
    },

    clearFilters() {
      return this.setFilters({ from: '', to: '', pattern_id: '', result: '' })
    },

    /** Every pattern, for the filter selects and the outside-problem form; fetched once. */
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

    async loadDetail(report: Id) {
      this.detailStatus = 'loading'
      this.detail = null
      this.detailError = ''
      this.notFound = false
      try {
        const { data } = await reportService.show(report)
        this.detail = data.data ?? null
        this.detailStatus = 'ok'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No pudimos cargar este intento.')
        this.notFound = normalized.status === 404
        this.detailError = normalized.detail
        this.detailStatus = 'error'
      }
    },
  },
})
