import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as patternService from '@/features/admin/services/adminPatternService'
import * as problemService from '@/features/admin/services/adminProblemService'
import type { Difficulty, Pattern, Problem, ProblemPayload } from '@/features/admin/types/admin'
import type { Id, PaginationMeta, ValidationErrors } from 'types/api'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** 'pattern' = the problems of one pattern; 'catalog' = every problem. */
type Scope = 'pattern' | 'catalog'

interface Filters {
  problem_name: string
  difficulty: Difficulty | ''
  /** Catalog-only pattern filter (id or slug); unused in the nested scope. */
  pattern: Id | ''
  page: number
}

const emptyFilters = (): Filters => ({ problem_name: '', difficulty: '', pattern: '', page: 1 })

export const useAdminProblemsStore = defineStore('adminProblems', {
  state: () => ({
    scope: 'catalog' as Scope,
    status: 'idle' as Status,
    items: [] as Problem[],
    meta: null as PaginationMeta | null,
    error: '',
    errorTitle: '',
    errorStatus: null as number | null,
    /** Distinguishes "this pattern does not exist" from a generic failure. */
    notFound: false,
    saving: false,
    fieldErrors: {} as ValidationErrors,
    /** Pattern in context; only meaningful in the 'pattern' scope. */
    pattern: '' as Id,
    patternDetail: null as Pattern | null,
    filters: emptyFilters(),
  }),
  getters: {
    isEmpty: (state): boolean => state.status === 'ok' && state.items.length === 0,
    hasFilters: (state): boolean =>
      Boolean(state.filters.problem_name || state.filters.difficulty || state.filters.pattern),
    patternName: (state): string => state.patternDetail?.pattern_name ?? String(state.pattern),
  },
  actions: {
    /** Entry point for the nested route: resolves the pattern, then its problems. */
    async loadForPattern(pattern: Id) {
      this.scope = 'pattern'
      this.pattern = pattern
      this.patternDetail = null
      this.items = []
      this.meta = null
      this.filters = emptyFilters()
      this.status = 'loading'
      this.error = ''
      this.errorStatus = null
      this.notFound = false

      try {
        const { data } = await patternService.show(pattern)
        this.patternDetail = data.data ?? null
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo cargar el patrón.')
        this.errorStatus = normalized.status
        this.errorTitle = normalized.title
        this.notFound = normalized.status === 404
        this.error = normalized.detail
        this.status = 'error'

        return
      }

      await this.loadProblems()
    },

    /** Entry point for the catalog route: every problem, no pattern in context. */
    async loadCatalog() {
      this.scope = 'catalog'
      this.pattern = ''
      this.patternDetail = null
      this.items = []
      this.meta = null
      this.filters = emptyFilters()

      await this.loadProblems()
    },

    async loadProblems() {
      this.status = 'loading'
      this.error = ''
      this.errorStatus = null
      this.notFound = false
      try {
        const { data } = await problemService.list({
          pattern: this.scope === 'pattern' ? this.pattern : this.filters.pattern || undefined,
          problem_name: this.filters.problem_name || undefined,
          difficulty: this.scope === 'catalog' ? this.filters.difficulty || undefined : undefined,
          page: this.filters.page,
        })
        this.items = data.data ?? []
        this.meta = (data.meta as unknown as PaginationMeta) ?? null
        this.status = 'ok'
      } catch (error) {
        const normalized = normalizeApiError(
          error,
          this.scope === 'pattern'
            ? 'No se pudieron cargar los problemas del patrón.'
            : 'No se pudo cargar el catálogo de problemas.',
        )
        this.errorStatus = normalized.status
        this.errorTitle = normalized.title
        this.notFound = normalized.status === 404
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    setFilters(partial: Partial<Filters>) {
      const resetPage = partial.page === undefined
      this.filters = { ...this.filters, ...partial, ...(resetPage ? { page: 1 } : {}) }

      return this.loadProblems()
    },

    clearError() {
      this.error = ''
      this.errorTitle = ''
      this.errorStatus = null
    },

    /** Returns the success message when saved; false when the API rejected the payload. */
    async save(payload: ProblemPayload, problem?: Id): Promise<string | false> {
      this.saving = true
      this.fieldErrors = {}
      this.error = ''
      this.errorStatus = null
      try {
        let successMessage: string | undefined
        if (problem === undefined) {
          // The endpoint is flat: the link travels in the body. An explicit
          // pattern_ids wins; otherwise fall back to the pattern in context.
          const patternIds =
            payload.pattern_ids ?? (this.patternDetail ? [this.patternDetail.id] : [])

          const { data } = await problemService.create({ ...payload, pattern_ids: patternIds })
          successMessage = data.message
        } else {
          const { data } = await problemService.update(problem, payload)
          successMessage = data.message
        }
        await this.loadProblems()

        return successMessage || 'Problema guardado correctamente.'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo guardar el problema.')
        if (normalized.status === 422) {
          this.fieldErrors = normalized.fields
        } else {
          this.error = normalized.detail
        }

        return false
      } finally {
        this.saving = false
      }
    },

    async remove(problem: Id): Promise<string | false> {
      this.saving = true
      this.error = ''
      this.errorStatus = null
      try {
        const { data } = await problemService.remove(problem)
        if (this.items.length === 1 && this.filters.page > 1) {
          this.filters = { ...this.filters, page: this.filters.page - 1 }
        }
        await this.loadProblems()

        return data.message || 'Problema eliminado correctamente.'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo eliminar el problema.')
        this.errorStatus = normalized.status
        this.errorTitle = normalized.title
        this.error = normalized.detail

        return false
      } finally {
        this.saving = false
      }
    },
  },
})
