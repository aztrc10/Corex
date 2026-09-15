import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as patternService from '@/features/admin/services/adminPatternService'
import * as prerequisiteService from '@/features/admin/services/adminPrerequisiteService'
import type { Pattern } from '@/features/admin/types/admin'
import type { Id, ValidationErrors } from 'types/api'

type Status = 'idle' | 'loading' | 'ok' | 'error'

export const useAdminPrerequisitesStore = defineStore('adminPrerequisites', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as Pattern[],
    error: '',
    errorTitle: '',
    /** Distinguishes "this pattern does not exist" from a generic failure. */
    notFound: false,
    saving: false,
    fieldErrors: {} as ValidationErrors,
    pattern: '' as Id,
    patternDetail: null as Pattern | null,
  }),
  getters: {
    isEmpty: (state): boolean => state.status === 'ok' && state.items.length === 0,
    patternName: (state): string => state.patternDetail?.pattern_name ?? String(state.pattern),
    assignedIds: (state): number[] => state.items.map((item) => item.id),
  },
  actions: {
    /** Entry point for the route: resolves the pattern, then its prerequisites. */
    async loadForPattern(pattern: Id) {
      this.pattern = pattern
      this.patternDetail = null
      this.items = []
      this.status = 'loading'
      this.clearError()
      this.notFound = false

      try {
        const { data } = await patternService.show(pattern)
        this.patternDetail = data.data ?? null
      } catch (error) {
        this.fail(error, 'No se pudo cargar el patrón.')

        return
      }

      await this.loadItems()
    },

    async loadItems() {
      this.status = 'loading'
      this.clearError()
      try {
        const { data } = await prerequisiteService.list(this.pattern)
        this.items = data.data ?? []
        this.status = 'ok'
      } catch (error) {
        this.fail(error, 'No se pudieron cargar los prerrequisitos.')
      }
    },

    fail(error: unknown, fallback: string) {
      const normalized = normalizeApiError(error, fallback)
      this.notFound = normalized.status === 404
      this.errorTitle = normalized.title
      this.error = normalized.detail
      this.status = 'error'
    },

    clearError() {
      this.error = ''
      this.errorTitle = ''
    },

    clearFieldErrors() {
      this.fieldErrors = {}
    },

    /** Runs a write; returns the backend message, or false when the API rejected it. */
    async write(request: () => Promise<{ data: { message?: string } }>, fallback: string) {
      this.saving = true
      this.fieldErrors = {}
      this.clearError()
      try {
        const { data } = await request()
        await this.loadItems()

        return data.message || fallback
      } catch (error) {
        const normalized = normalizeApiError(error, 'No se pudo guardar el prerrequisito.')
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

    add(prerequisiteId: number): Promise<string | false> {
      return this.write(
        () => prerequisiteService.create(this.pattern, { prerequisite_pattern_id: prerequisiteId }),
        'Prerequisito agregado correctamente.',
      )
    },

    replace(current: Id, prerequisiteId: number): Promise<string | false> {
      return this.write(
        () =>
          prerequisiteService.update(this.pattern, current, {
            prerequisite_pattern_id: prerequisiteId,
          }),
        'Prerequisito actualizado correctamente.',
      )
    },

    remove(prerequisite: Id): Promise<string | false> {
      return this.write(
        () => prerequisiteService.remove(this.pattern, prerequisite),
        'Prerequisito eliminado correctamente.',
      )
    },
  },
})
