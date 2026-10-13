import { defineStore } from 'pinia';

import { normalizeApiError } from '@/shared/utils/http';
import { useAuthStore } from '@/features/auth/stores/authStore';
import * as problemService from '@/features/problems/services/problemService';
import { reportDraftStorage } from '@/features/reports/services/reportDraftStorage';
import * as reportService from '@/features/reports/services/reportService';
import type {
  ProblemOption,
  ProblemPickerFilters,
  ReportDraftFields,
  ReportFeedback,
  ReportFeedbackMeta,
  ReportPayload,
} from '@/features/reports/types/reports';
import type { PaginationMeta, ValidationErrors } from 'types/api';
import type { PatternState, PatternSummary } from 'types/memory';

type Status = 'idle' | 'loading' | 'ok' | 'error';

/** Recording an attempt: the problem search and the submission with its feedback. */
export const useReportFormStore = defineStore('reportForm', {
  state: () => ({
    problems: [] as ProblemOption[],
    problemsMeta: null as PaginationMeta | null,
    problemsStatus: 'idle' as Status,
    problemFilters: {
      problem_name: '',
      difficulty: '',
      platform: '',
      pattern: '',
      page: 1,
    } as ProblemPickerFilters,
    saving: false,
    fieldErrors: {} as ValidationErrors,
    error: '',
    /** The FSRS service was down: nothing was saved and the same form can be sent again. */
    serviceUnavailable: false,
    feedback: null as ReportFeedback | null,
    /** The catalog problem the page was opened with (`?problem=`), already chosen in step 01. */
    presetProblem: null as ProblemOption | null,
  }),
  actions: {
    async searchProblems(partial: Partial<ProblemPickerFilters> = {}) {
      const resetPage = partial.page === undefined;
      this.problemFilters = {
        ...this.problemFilters,
        ...partial,
        ...(resetPage ? { page: 1 } : {}),
      };
      this.problemsStatus = 'loading';
      // Each search replaces the filters; reset also invalidates pending responses.
      const filters = this.problemFilters;
      try {
        const { data } = await problemService.list({
          problem_name: filters.problem_name || undefined,
          difficulty: filters.difficulty || undefined,
          platform: filters.platform || undefined,
          pattern: filters.pattern || undefined,
          page: filters.page,
        });
        if (this.problemFilters !== filters) return;
        this.problems = data.data ?? [];
        this.problemsMeta = (data.meta as unknown as PaginationMeta) ?? null;
        this.problemsStatus = 'ok';
      } catch {
        if (this.problemFilters !== filters) return;
        this.problemsStatus = 'error';
      }
    },

    /**
     * Loads the catalog problem the form should start with. A problem that no longer exists just
     * leaves the picker as usual.
     */
    async loadPresetProblem(problem: string) {
      this.presetProblem = null;
      if (!problem) return;

      try {
        const { data } = await problemService.show(problem);
        this.presetProblem = data.data ?? null;
      } catch {
        this.presetProblem = null;
      }
    },

    /** Returns true once the attempt is recorded; errors are left on the store for the form. */
    async submit(payload: ReportPayload, pattern: PatternSummary): Promise<boolean> {
      this.saving = true;
      this.fieldErrors = {};
      this.error = '';
      this.serviceUnavailable = false;
      try {
        const { data } = await reportService.create(payload);
        this.feedback = {
          message: data.message ?? 'Intento registrado.',
          state: data.data as PatternState,
          meta: data.meta as unknown as ReportFeedbackMeta,
          pattern,
        };
        this.discardDraft();

        return true;
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo registrar el intento.');
        if (normalized.status === 422) {
          this.fieldErrors = normalized.fields;
        } else if (normalized.status === 503) {
          this.serviceUnavailable = true;
        } else {
          this.error = normalized.detail;
        }

        return false;
      } finally {
        this.saving = false;
      }
    },

    /**
     * This account's draft for a form opened on `context`. Any other draft is dropped on the way:
     * it belongs to another account, or to a form opened on something else.
     */
    takeDraft(context: string): ReportDraftFields | null {
      const draft = reportDraftStorage.get();
      if (!draft) return null;
      if (draft.userId === useAuthStore().user?.id && draft.context === context) return draft.fields;

      reportDraftStorage.clear();

      return null;
    },

    saveDraft(context: string, fields: ReportDraftFields) {
      const userId = useAuthStore().user?.id;
      if (userId !== undefined) reportDraftStorage.set({ userId, context, fields });
    },

    discardDraft() {
      reportDraftStorage.clear();
    },

    /** Back to an empty form; the problem search keeps its filters. */
    reset() {
      this.feedback = null;
      this.fieldErrors = {};
      this.error = '';
      this.serviceUnavailable = false;
    },
  },
});
