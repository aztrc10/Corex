import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/patterns/services/patternService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
  progress: vi.fn<AnyMockFn>(),
  listAttempts: vi.fn<AnyMockFn>(),
}))

import * as patternService from '@/features/patterns/services/patternService'
import { usePatternsStore } from '@/features/patterns/stores/patternsStore'
import { useAuthStore } from '@/features/auth/stores/authStore'

const list = patternService.list as unknown as Mock<AnyMockFn>

const summary = {
  total: 27,
  started: 14,
  unpracticed: 13,
  overdue: 3,
  oldest_overdue_due: '2026-09-14T10:00:00.000000Z',
  due_this_week: 5,
  due_tomorrow: 2,
  average_retention: 0.89,
}

const page = (items: unknown[] = []) => ({
  data: {
    data: items,
    meta: {
      current_page: 1,
      last_page: 1,
      per_page: 20,
      total: items.length,
      from: 1,
      to: 1,
      summary,
    },
  },
})

describe('patternsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  // The store outlives the page: a revisit reloads the same query, and the empty answer it holds
  // stays on screen meanwhile instead of turning back into a skeleton.
  it('stays empty while the same query reloads', async () => {
    list.mockResolvedValueOnce(page())
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = usePatternsStore()

    await store.load()
    void store.load()

    expect(store.status).toBe('loading')
    expect(store.isEmpty).toBe(true)
  })

  it('does not call a different query empty before it answers', async () => {
    list.mockResolvedValueOnce(page())
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = usePatternsStore()

    await store.load()
    void store.setFilters({ pattern_name: 'two' })

    expect(store.isEmpty).toBe(false)
  })

  it('sends only the filters the user set, without the default order, and goes back to page 1', async () => {
    list.mockResolvedValue(page())
    const store = usePatternsStore()
    store.filters.page = 2

    await store.setFilters({ review: 'overdue' })

    expect(list).toHaveBeenCalledWith({
      pattern_name: undefined,
      tier: undefined,
      review: 'overdue',
      order: undefined,
      page: 1,
    })
  })

  it('narrows the list to the goal of the user unless the whole catalogue is asked for', async () => {
    list.mockResolvedValue(page())
    useAuthStore().user = {
      id: 1,
      name: 'Ada Lovelace',
      username: null,
      email: 'ada@corex.app',
      role: 'user',
      has_completed_onboarding: true,
      practice: { goal: 'competitive', level: 'advanced', platforms: ['codeforces'], ratings: {}, known_pattern_ids: [] },
      last_login_at: null,
      created_at: '2026-01-01T00:00:00.000000Z',
    }
    const store = usePatternsStore()

    await store.load()
    await store.setFilters({ scope: 'all' })

    expect(store.hasScopeChoice).toBe(true)
    expect(list).toHaveBeenNthCalledWith(1, expect.objectContaining({ track: 'competitive' }))
    expect(list).toHaveBeenNthCalledWith(2, expect.objectContaining({ track: undefined }))
  })

  it('stops the goal at its competitive target, and only on the user\'s own scope', async () => {
    list.mockResolvedValue(page())
    useAuthStore().user = {
      id: 1,
      name: 'Ada Lovelace',
      username: null,
      email: 'ada@corex.app',
      role: 'user',
      has_completed_onboarding: true,
      practice: {
        goal: 'competitive',
        level: 'intermediate',
        platforms: ['codeforces'],
        ratings: {},
        known_pattern_ids: [],
        target_tier: 3,
      },
      last_login_at: null,
      created_at: '2026-01-01T00:00:00.000000Z',
    }
    const store = usePatternsStore()

    await store.load()
    await store.setFilters({ scope: 'all' })

    expect(list).toHaveBeenNthCalledWith(1, expect.objectContaining({ track: 'competitive', max_tier: 3 }))
    expect(list).toHaveBeenNthCalledWith(2, expect.objectContaining({ max_tier: undefined }))
  })

  it('narrows the list to the interview track for someone improving their logic', async () => {
    list.mockResolvedValue(page())
    useAuthStore().user = {
      id: 1,
      name: 'Ada Lovelace',
      username: null,
      email: 'ada@corex.app',
      role: 'user',
      has_completed_onboarding: true,
      practice: { goal: 'general', level: 'beginner', platforms: ['leetcode'], ratings: {}, known_pattern_ids: [] },
      last_login_at: null,
      created_at: '2026-01-01T00:00:00.000000Z',
    }
    const store = usePatternsStore()

    await store.load()

    expect(store.hasScopeChoice).toBe(true)
    expect(list).toHaveBeenCalledWith(expect.objectContaining({ track: 'interview' }))
  })

  it('keeps the page when only the page changes and sends a non-default order', async () => {
    list.mockResolvedValue(page())
    const store = usePatternsStore()
    store.filters.order = 'next_review'

    await store.setFilters({ page: 2 })

    expect(list).toHaveBeenCalledWith(expect.objectContaining({ order: 'next_review', page: 2 }))
  })

  it('reads the catalog summary from the list meta', async () => {
    list.mockResolvedValue(page([{ id: 1 }]))
    const store = usePatternsStore()

    await store.load()

    expect(store.summary).toEqual(summary)
    expect(store.status).toBe('ok')
  })

  it('keeps the previous results and exposes the field errors on a 422', async () => {
    list.mockResolvedValueOnce(page([{ id: 1 }]))
    const store = usePatternsStore()
    await store.load()

    list.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          title: 'Datos no válidos',
          detail: 'Revisa',
          errors: { tier: ['El tier debe ser 1, 2 o 3.'] },
        },
      },
    })
    await store.setFilters({ tier: 3 })

    expect(store.fieldErrors.tier).toEqual(['El tier debe ser 1, 2 o 3.'])
    expect(store.items).toHaveLength(1)
    expect(store.status).toBe('ok')
  })
})

describe('patternsStore stale answers', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('keeps the results of the latest request when an older one answers last', async () => {
    let answerFirst: (value: unknown) => void = () => {}
    list.mockImplementationOnce(() => new Promise((resolve) => (answerFirst = resolve)))
    list.mockResolvedValueOnce(page([{ id: 2 }]))
    const store = usePatternsStore()

    const first = store.setFilters({ pattern_name: 'bin' })
    await store.setFilters({ pattern_name: 'binary' })
    answerFirst(page([{ id: 1 }]))
    await first

    expect(store.items).toEqual([{ id: 2 }])
  })
})
