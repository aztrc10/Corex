import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import * as problemService from '@/features/problems/services/problemService'
import type { ProblemLookup } from '@/features/problems/types/problems'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** Grows with every lookup and every clear: an answer for an older link is dropped. */
let latestLookup = 0

/**
 * What a pasted judge link points to, for the catalog's link box and the report form. Both clear it
 * on their way in, so an answer never shows for a link it was not asked about.
 */
export const useProblemLookupStore = defineStore('problemLookup', {
  state: () => ({
    result: null as ProblemLookup | null,
    status: 'idle' as Status,
    error: '',
  }),
  actions: {
    /** Asks the API what a pasted link points to; an empty link clears the last answer. */
    async run(url: string) {
      const lookup = ++latestLookup
      this.result = null
      this.error = ''

      if (!url.trim()) {
        this.status = 'idle'
        return
      }

      this.status = 'loading'
      try {
        const { data } = await problemService.lookup(url.trim())
        if (lookup !== latestLookup) return

        this.result = data.data as ProblemLookup
        this.status = 'ok'
      } catch (error) {
        if (lookup !== latestLookup) return

        const normalized = normalizeApiError(error, 'No pudimos revisar el link.')
        this.error = normalized.fields.url?.[0] ?? normalized.detail
        this.status = 'error'
      }
    },

    clear() {
      latestLookup++
      this.result = null
      this.status = 'idle'
      this.error = ''
    },
  },
})
