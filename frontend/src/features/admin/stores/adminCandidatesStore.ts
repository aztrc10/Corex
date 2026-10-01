import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as candidateService from '@/features/admin/services/adminCandidateService'
import type { CandidateApprovalPayload, ProblemCandidate } from '@/features/admin/types/admin'
import type { PaginationMeta, ValidationErrors } from 'types/api'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** The candidate inbox: problems outside the catalog that enough users reported. */
export const useAdminCandidatesStore = defineStore('adminCandidates', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as ProblemCandidate[],
    meta: null as PaginationMeta | null,
    page: 1,
    error: '',
    errorTitle: '',
    errorStatus: null as number | null,
    saving: false,
    fieldErrors: {} as ValidationErrors,
  }),
  getters: {
    isEmpty: (state): boolean => state.status === 'ok' && state.items.length === 0,
  },
  actions: {
    /**
     * Loads a page of the inbox; without one, reloads the current page. A page left empty because
     * its candidates were reviewed meanwhile, here or by another admin, gives way to the last page.
     */
    async load(page?: number): Promise<void> {
      this.page = page ?? this.page
      this.status = 'loading'
      this.error = ''
      this.errorStatus = null
      try {
        const { data } = await candidateService.list(this.page)
        const items = data.data ?? []
        const meta = (data.meta as unknown as PaginationMeta) ?? null
        if (items.length === 0 && meta && this.page > meta.last_page) {
          return this.load(meta.last_page)
        }

        this.items = items
        this.meta = meta
        this.status = 'ok'
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudieron cargar los candidatos.')
        this.errorStatus = normalized.status
        this.errorTitle = normalized.title
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    clearError() {
      this.error = ''
      this.errorTitle = ''
      this.errorStatus = null
    },

    /** Returns the success message; false when the API refused it (errors stay on the store). */
    async approve(candidate: number, payload: CandidateApprovalPayload): Promise<string | false> {
      return this.review(
        async () => (await candidateService.approve(candidate, payload)).data.message,
        'No se pudo aprobar el candidato.',
        'Candidato aprobado y agregado al catálogo.',
      )
    },

    async reject(candidate: number): Promise<string | false> {
      return this.review(
        async () => (await candidateService.reject(candidate)).data.message,
        'No se pudo rechazar el candidato.',
        'Candidato rechazado.',
      )
    },

    /**
     * Either way the candidate leaves the inbox, so the page reloads; one that another admin reviewed
     * first (409) is gone as well.
     */
    async review(
      send: () => Promise<string | undefined>,
      fallbackError: string,
      fallbackMessage: string,
    ): Promise<string | false> {
      this.saving = true
      this.fieldErrors = {}
      this.clearError()
      try {
        const message = await send()
        await this.load()

        return message || fallbackMessage
      } catch (error) {
        const normalized = normalizeApiError(error, fallbackError)
        if (normalized.status === 422) {
          this.fieldErrors = normalized.fields
        } else {
          // Reloaded first: loading clears the error this answer leaves on the store.
          if (normalized.status === 409) await this.load()
          this.errorStatus = normalized.status
          this.errorTitle = normalized.title
          this.error = normalized.detail
        }

        return false
      } finally {
        this.saving = false
      }
    },
  },
})
