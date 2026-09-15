import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as reportService from '@/features/reports/services/reportService'
import type {
  ProblemFilters,
  ProblemOption,
  ReportFeedback,
  ReportFeedbackMeta,
  ReportPayload,
} from '@/features/reports/types/reports'
import type { PaginationMeta, ValidationErrors } from 'types/api'
import type { PatternState, PatternSummary } from 'types/memory'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** Recording an attempt: the problem search and the submission with its feedback. */
export const useReportFormStore = defineStore('reportForm', {
  state: () => ({
    problems: [] as ProblemOption[],
    problemsMeta: null as PaginationMeta | null,
    problemsStatus: 'idle' as Status,
    problemFilters: { problem_name: '', difficulty: '', pattern: '', page: 1 } as ProblemFilters,
    saving: false,
    fieldErrors: {} as ValidationErrors,
    error: '',
    /** The FSRS service was down: nothing was saved and the same form can be sent again. */
    serviceUnavailable: false,
    feedback: null as ReportFeedback | null,
  }),
  actions: {
    async searchProblems(partial: Partial<ProblemFilters> = {}) {
      const resetPage = partial.page === undefined
      this.problemFilters = {
        ...this.problemFilters,
        ...partial,
        ...(resetPage ? { page: 1 } : {}),
      }
      this.problemsStatus = 'loading'
      try {
        const { data } = await reportService.listProblems({
          problem_name: this.problemFilters.problem_name || undefined,
          difficulty: this.problemFilters.difficulty || undefined,
          pattern: this.problemFilters.pattern || undefined,
          page: this.problemFilters.page,
        })
        this.problems = data.data ?? []
        this.problemsMeta = (data.meta as unknown as PaginationMeta) ?? null
        this.problemsStatus = 'ok'
      } catch {
        this.problemsStatus = 'error'
      }
    },

    /** Returns true once the attempt is recorded; errors are left on the store for the form. */
    async submit(payload: ReportPayload, pattern: PatternSummary): Promise<boolean> {
      this.saving = true
      this.fieldErrors = {}
      this.error = ''
      this.serviceUnavailable = false
      try {
        const { data } = await reportService.create(payload)
        this.feedback = {
          message: data.message ?? 'Intento registrado.',
          state: data.data as PatternState,
          meta: data.meta as unknown as ReportFeedbackMeta,
          pattern,
        }

        return true
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo registrar el intento.')
        if (normalized.status === 422) {
          this.fieldErrors = normalized.fields
        } else if (normalized.status === 503) {
          this.serviceUnavailable = true
        } else {
          this.error = normalized.detail
        }

        return false
      } finally {
        this.saving = false
      }
    },

    /** Back to an empty form; the problem search keeps its filters. */
    reset() {
      this.feedback = null
      this.fieldErrors = {}
      this.error = ''
      this.serviceUnavailable = false
    },
  },
})
