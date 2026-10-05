import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/reports/services/reportService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
  create: vi.fn<AnyMockFn>(),
}))

vi.mock('@/features/problems/services/problemService', () => ({
  listPatterns: vi.fn<AnyMockFn>(),
}))

import * as reportService from '@/features/reports/services/reportService'
import { useReportsStore } from '@/features/reports/stores/reportsStore'

const list = reportService.list as unknown as Mock<AnyMockFn>
const show = reportService.show as unknown as Mock<AnyMockFn>

const emptyPage = {
  data: {
    data: [],
    meta: { current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null },
  },
}

describe('reportsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  // The store outlives the page: a revisit reloads the same query, and the empty answer it holds
  // stays on screen meanwhile instead of turning back into a skeleton.
  it('stays empty while the same query reloads', async () => {
    list.mockResolvedValueOnce(emptyPage)
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = useReportsStore()

    await store.load()
    void store.load()

    expect(store.status).toBe('loading')
    expect(store.isEmpty).toBe(true)
  })

  it('does not call a different query empty before it answers', async () => {
    list.mockResolvedValueOnce(emptyPage)
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = useReportsStore()

    await store.load()
    void store.setFilters({ result: 'failed' })

    expect(store.isEmpty).toBe(false)
  })

  it('sends only the filters the user set and goes back to page 1', async () => {
    list.mockResolvedValue(emptyPage)
    const store = useReportsStore()
    store.filters.page = 3

    await store.setFilters({ result: 'failed' })

    expect(list).toHaveBeenCalledWith({
      from: undefined,
      to: undefined,
      pattern_id: undefined,
      result: 'failed',
      order: undefined,
      page: 1,
    })
  })

  it('keeps a date validation error next to its filter', async () => {
    list.mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { to: ['La fecha final debe ser igual o posterior a la inicial.'] } },
      },
    })
    const store = useReportsStore()

    await store.setFilters({ from: '2026-09-10', to: '2026-09-01' })

    expect(store.fieldErrors.to?.[0]).toBe(
      'La fecha final debe ser igual o posterior a la inicial.',
    )
    expect(store.status).toBe('ok')
  })

  it('flags a missing report as not found', async () => {
    show.mockRejectedValue({
      response: { status: 404, data: { detail: 'El report solicitado no existe.' } },
    })
    const store = useReportsStore()

    await store.loadDetail(999)

    expect(store.notFound).toBe(true)
    expect(store.detail).toBeNull()
    expect(store.detailStatus).toBe('error')
  })
})
