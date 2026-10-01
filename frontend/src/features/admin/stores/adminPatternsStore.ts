import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as patternService from '@/features/admin/services/adminPatternService'
import type { Pattern, PatternPayload, Tier } from '@/features/admin/types/admin'
import type { Id, PaginationMeta, ValidationErrors } from 'types/api'

type Status = 'idle' | 'loading' | 'ok' | 'error'

interface Filters {
  pattern_name: string
  tier: Tier | ''
  page: number
}

export const useAdminPatternsStore = defineStore('adminPatterns', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as Pattern[],
    meta: null as PaginationMeta | null,
    error: '',
    errorTitle: '',
    errorStatus: null as number | null,
    saving: false,
    fieldErrors: {} as ValidationErrors,
    filters: { pattern_name: '', tier: '', page: 1 } as Filters,
    /** Whole catalog, cached for the selects that need every pattern. */
    options: [] as Pattern[],
  }),
  getters: {
    isEmpty: (state): boolean => state.status === 'ok' && state.items.length === 0,
    hasFilters: (state): boolean => Boolean(state.filters.pattern_name || state.filters.tier),
  },
  actions: {
    async load() {
      this.status = 'loading'
      this.error = ''
      this.errorStatus = null
      try {
        const { data } = await patternService.list({
          pattern_name: this.filters.pattern_name || undefined,
          tier: this.filters.tier || undefined,
          page: this.filters.page,
        })
        this.items = data.data ?? []
        this.meta = (data.meta as unknown as PaginationMeta) ?? null
        this.status = 'ok'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo cargar la lista de patrones.')
        this.errorStatus = normalized.status
        this.errorTitle = normalized.title
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    /** Fetches patterns once, for the filter and the link picker (first page only —
     * the backend paginates at a fixed size and does not accept per_page). */
    async loadOptions() {
      if (this.options.length > 0) return

      try {
        // Every pattern at once: the catalog stays well under the API's page limit of 100.
        const { data } = await patternService.list({ per_page: 100 })
        this.options = data.data ?? []
      } catch {
        // A failed picker must not break the page it lives on.
        this.options = []
      }
    },

    setFilters(partial: Partial<Filters>) {
      // Any filter change other than the page itself goes back to page 1.
      const resetPage = partial.page === undefined
      this.filters = { ...this.filters, ...partial, ...(resetPage ? { page: 1 } : {}) }

      return this.load()
    },

    clearError() {
      this.error = ''
      this.errorTitle = ''
      this.errorStatus = null
    },

    /** Returns the success message when saved; false when the API rejected the payload. */
    async save(payload: PatternPayload, idOrSlug?: Id): Promise<string | false> {
      this.saving = true
      this.fieldErrors = {}
      this.error = ''
      this.errorStatus = null
      try {
        let successMessage: string | undefined
        if (idOrSlug === undefined) {
          const { data } = await patternService.create(payload)
          successMessage = data.message
        } else {
          const { data } = await patternService.update(idOrSlug, payload)
          successMessage = data.message
        }
        await this.load()

        return successMessage || 'Patrón guardado correctamente.'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo guardar el patrón.')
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

    async remove(idOrSlug: Id): Promise<string | false> {
      this.saving = true
      this.error = ''
      this.errorStatus = null
      try {
        const { data } = await patternService.remove(idOrSlug)
        // Stepping back a page avoids landing on an empty tail page.
        if (this.items.length === 1 && this.filters.page > 1) {
          this.filters = { ...this.filters, page: this.filters.page - 1 }
        }
        await this.load()

        return data.message || 'Patrón eliminado correctamente.'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo eliminar el patrón.')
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
