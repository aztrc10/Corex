import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/problems/services/problemService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
  listPatterns: vi.fn<AnyMockFn>(),
}))

import * as problemService from '@/features/problems/services/problemService'
import { useProblemDetailStore } from '@/features/problems/stores/problemDetailStore'
import { useProblemsStore } from '@/features/problems/stores/problemsStore'

type AnyMock = Mock<AnyMockFn>

const list = problemService.list as unknown as AnyMock
const show = problemService.show as unknown as AnyMock

const emptyPage = { data: { data: [], meta: { current_page: 1, last_page: 1, total: 0 } } }

describe('problemsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    list.mockResolvedValue(emptyPage)
  })

  // The store outlives the page: a revisit reloads the same query, and the empty answer it holds
  // stays on screen meanwhile instead of turning back into a skeleton.
  it('stays empty while the same query reloads', async () => {
    list.mockResolvedValueOnce(emptyPage)
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = useProblemsStore()

    await store.load()
    void store.load()

    expect(store.status).toBe('loading')
    expect(store.isEmpty).toBe(true)
  })

  it('does not call a different query empty before it answers', async () => {
    list.mockResolvedValueOnce(emptyPage)
    list.mockReturnValueOnce(new Promise(() => {}))
    const store = useProblemsStore()

    await store.load()
    void store.setFilters({ problem_name: 'sum' })

    expect(store.isEmpty).toBe(false)
  })

  it('sends only the filters that are set, platform included', async () => {
    const store = useProblemsStore()

    await store.setFilters({ platform: 'codeforces', difficulty: 'easy' })

    expect(list).toHaveBeenLastCalledWith({
      problem_name: undefined,
      difficulty: 'easy',
      platform: 'codeforces',
      pattern: undefined,
      page: 1,
    })
    expect(store.hasFilters).toBe(true)
  })

  it('goes back to the first page when a filter changes, but not when the page does', async () => {
    const store = useProblemsStore()
    await store.setFilters({ page: 3 })
    expect(store.filters.page).toBe(3)

    await store.setFilters({ platform: 'cses' })

    expect(store.filters.page).toBe(1)
  })

  it('keeps the list and reports an invalid filter', async () => {
    list.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { platform: ['La plataforma debe ser válida.'] } } },
    })
    const store = useProblemsStore()

    await store.setFilters({ platform: 'cses' })

    expect(store.status).toBe('ok')
    expect(store.fieldErrors.platform).toEqual(['La plataforma debe ser válida.'])
  })
})

describe('problemDetailStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('tells a missing problem apart from a failed load', async () => {
    show.mockRejectedValueOnce({
      response: { status: 404, data: { detail: 'El problema solicitado no existe.' } },
    })
    const store = useProblemDetailStore()

    await store.load('nope')

    expect(store.notFound).toBe(true)
    expect(store.problem).toBeNull()
  })

  it('drops an answer for a problem the user already left', async () => {
    let answerOld: (value: unknown) => void = () => {}
    show
      .mockReturnValueOnce(new Promise((resolve) => (answerOld = resolve)))
      .mockResolvedValueOnce({ data: { data: { id: 2, slug: 'two-sum' } } })
    const store = useProblemDetailStore()

    const older = store.load('first')
    await store.load('two-sum')
    answerOld({ data: { data: { id: 1, slug: 'first' } } })
    await older

    expect(store.problem?.slug).toBe('two-sum')
    expect(store.isLoaded('two-sum')).toBe(true)
  })
})
