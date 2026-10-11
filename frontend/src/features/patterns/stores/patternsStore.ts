import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { goalTrack } from '@/shared/utils/practice'
import { isKnownEmpty, queryKey } from '@/shared/utils/query'
import * as patternService from '@/features/patterns/services/patternService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { PatternListParams } from '@/features/patterns/services/patternService'
import type {
  CatalogSummary,
  PatternCatalogItem,
  PatternFilters,
  PatternListMeta,
} from '@/features/patterns/types/patterns'
import type { ValidationErrors } from 'types/api'
import type { GoalTrack } from 'types/practice'

type Status = 'idle' | 'loading' | 'ok' | 'error'

const emptyFilters = (): PatternFilters => ({
  scope: 'mine',
  pattern_name: '',
  tier: '',
  review: '',
  order: 'catalog',
  page: 1,
})

/** The track the user's goal narrows the list to; every goal narrows it, once there is a profile. */
function narrowGoal(): GoalTrack | undefined {
  const goal = useAuthStore().user?.practice?.goal

  return goal ? goalTrack(goal) : undefined
}

/** The highest tier of the user's competitive target, when they set one. */
function targetTier(): number | undefined {
  const practice = useAuthStore().user?.practice

  return practice?.goal === 'competitive' ? (practice.target_tier ?? undefined) : undefined
}

/** Only the filters the user actually set reach the API; `catalog` is its default order. */
function toParams(filters: PatternFilters): PatternListParams {
  const mine = filters.scope === 'mine'

  return {
    track: mine ? narrowGoal() : undefined,
    max_tier: mine ? targetTier() : undefined,
    pattern_name: filters.pattern_name || undefined,
    tier: filters.tier || undefined,
    review: filters.review || undefined,
    order: filters.order === 'catalog' ? undefined : filters.order,
    page: filters.page,
  }
}

/** Grows with every list request: a response that is no longer the latest one is dropped. */
let latestRequest = 0

/** The user's pattern catalog with their memory of each pattern. */
export const usePatternsStore = defineStore('patterns', {
  state: () => ({
    status: 'idle' as Status,
    items: [] as PatternCatalogItem[],
    meta: null as PatternListMeta | null,
    error: '',
    fieldErrors: {} as ValidationErrors,
    answeredFor: null as string | null,
    filters: emptyFilters(),
  }),
  getters: {
    summary: (state): CatalogSummary | null => state.meta?.summary ?? null,
    hasScopeChoice: (): boolean => narrowGoal() !== undefined,
    isEmpty: (state): boolean => isKnownEmpty(state, queryKey(toParams(state.filters))),
    hasFilters: (state): boolean =>
      Boolean(state.filters.pattern_name || state.filters.tier || state.filters.review),
  },
  actions: {
    async load() {
      const request = ++latestRequest
      this.status = 'loading'
      this.error = ''
      this.fieldErrors = {}
      const params = toParams(this.filters)
      try {
        const { data } = await patternService.list(params)
        if (request !== latestRequest) return
        this.items = data.data ?? []
        this.meta = (data.meta as unknown as PatternListMeta) ?? null
        this.answeredFor = queryKey(params)
        this.status = 'ok'
      } catch (error) {
        if (request !== latestRequest) return
        const normalized = normalizeApiError(error, 'No pudimos cargar los patrones.')
        if (normalized.status === 422) {
          // An invalid filter is reported above the table; the last results stay on screen.
          this.fieldErrors = normalized.fields
          this.status = 'ok'

          return
        }
        this.error = normalized.detail
        this.status = 'error'
      }
    },

    setFilters(partial: Partial<PatternFilters>) {
      // Any change other than the page itself goes back to page 1.
      const resetPage = partial.page === undefined
      this.filters = { ...this.filters, ...partial, ...(resetPage ? { page: 1 } : {}) }

      return this.load()
    },

    clearFilters() {
      return this.setFilters({ pattern_name: '', tier: '', review: '' })
    },
  },
})
