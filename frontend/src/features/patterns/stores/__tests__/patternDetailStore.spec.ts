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
import { usePatternDetailStore } from '@/features/patterns/stores/patternDetailStore'

const show = patternService.show as unknown as Mock<AnyMockFn>
const progress = patternService.progress as unknown as Mock<AnyMockFn>
const listAttempts = patternService.listAttempts as unknown as Mock<AnyMockFn>

const detail = { id: 4, pattern_name: 'HashMap / HashSet', slug: 'hashmap-hashset', tier: 1 }
const progressData = { pattern: detail, state: null, curve: null, projection: null }

describe('patternDetailStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('loads the detail and the progress together, then the attempts of the pattern', async () => {
    show.mockResolvedValue({ data: { data: detail } })
    progress.mockResolvedValue({ data: { data: progressData } })
    listAttempts.mockResolvedValue({ data: { data: [{ id: 1 }], meta: { total: 14 } } })
    const store = usePatternDetailStore()

    await store.load('hashmap-hashset')

    expect(show).toHaveBeenCalledWith('hashmap-hashset')
    expect(progress).toHaveBeenCalledWith('hashmap-hashset')
    expect(listAttempts).toHaveBeenCalledWith(4)
    expect(store.isLoaded('hashmap-hashset')).toBe(true)
    expect(store.attemptsTotal).toBe(14)
  })

  it('flags a missing pattern', async () => {
    show.mockRejectedValue({
      response: { status: 404, data: { detail: 'El patrón solicitado no existe.' } },
    })
    progress.mockRejectedValue({ response: { status: 404, data: {} } })
    const store = usePatternDetailStore()

    await store.load('nope')

    expect(store.notFound).toBe(true)
    expect(store.status).toBe('error')
    expect(listAttempts).not.toHaveBeenCalled()
  })

  it('keeps the pattern on screen when only its attempts fail', async () => {
    show.mockResolvedValue({ data: { data: detail } })
    progress.mockResolvedValue({ data: { data: progressData } })
    listAttempts.mockRejectedValue({ response: { status: 500, data: {} } })
    const store = usePatternDetailStore()

    await store.load('hashmap-hashset')

    expect(store.status).toBe('ok')
    expect(store.attemptsStatus).toBe('error')
    expect(store.detail).toEqual(detail)
  })
})

describe('patternDetailStore stale answers', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('ignores the answer of a pattern the user already left', async () => {
    let answerFirst: (value: unknown) => void = () => {}
    show.mockImplementationOnce(() => new Promise((resolve) => (answerFirst = resolve)))
    progress.mockResolvedValue({ data: { data: progressData } })
    show.mockResolvedValueOnce({ data: { data: { ...detail, id: 9, slug: 'two-pointers' } } })
    listAttempts.mockResolvedValue({ data: { data: [], meta: { total: 0 } } })
    const store = usePatternDetailStore()

    const first = store.load('hashmap-hashset')
    await store.load('two-pointers')
    answerFirst({ data: { data: detail } })
    await first

    expect(store.key).toBe('two-pointers')
    expect(store.detail?.id).toBe(9)
  })

  it('exposes the memory and the target retention of the pattern', async () => {
    show.mockResolvedValue({ data: { data: detail } })
    progress.mockResolvedValue({
      data: { data: { ...progressData, curve: { desired_retention: 0.85, points: [] } } },
    })
    listAttempts.mockResolvedValue({ data: { data: [], meta: { total: 0 } } })
    const store = usePatternDetailStore()

    await store.load('hashmap-hashset')

    expect(store.memory).toBeNull()
    expect(store.target).toBe(0.85)
  })
})
