import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { useAuthStore } from '@/features/auth/stores/authStore'
import * as practiceService from '@/features/practice/services/practiceService'
import type { ValidationErrors } from 'types/api'
import type { PracticeProfile } from 'types/practice'

/**
 * The practice profile lives on the signed-in user, so this store owns only the request around it:
 * saving, the field errors the API sends back, and a general error.
 */
export const usePracticeStore = defineStore('practice', {
  state: () => ({
    saving: false,
    error: '',
    fieldErrors: {} as ValidationErrors,
  }),
  getters: {
    profile(): PracticeProfile | null {
      return useAuthStore().user?.practice ?? null
    },
    knownIds(): Set<number> {
      return new Set(this.profile?.known_pattern_ids ?? [])
    },
  },
  actions: {
    /** True once saved; the refreshed user replaces the one in session. */
    async save(profile: PracticeProfile): Promise<boolean> {
      this.saving = true
      this.error = ''
      this.fieldErrors = {}
      try {
        const { data } = await practiceService.save(profile)
        const auth = useAuthStore()
        if (data.data && auth.user) auth.user = data.data

        return true
      } catch (error) {
        const normalized = normalizeApiError(error, 'No pudimos guardar tu perfil de práctica.')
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

    clearErrors() {
      this.error = ''
      this.fieldErrors = {}
    },
  },
})
