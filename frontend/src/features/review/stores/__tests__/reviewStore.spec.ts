import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import * as reviewService from '@/features/review/services/reviewService'
import { useReviewStore } from '@/features/review/stores/reviewStore'
import type { ReviewQueueItem } from '@/features/review/types/review'

vi.mock('@/features/review/services/reviewService')

function item(patternId: number): ReviewQueueItem {
  return {
    pattern: {
      id: patternId,
      pattern_name: `Pattern ${patternId}`,
      slug: `p-${patternId}`,
      tier: 1,
    },
    state: {
      state: 'review',
      stability: 5,
      difficulty: 5,
      retention: 0.8,
      strength: 'fragile',
      last_review: '2026-09-20T10:00:00.000000Z',
      next_review_due: '2026-09-22T10:00:00.000000Z',
    },
    due_date: '2026-09-22',
    is_overdue: true,
    suggested_problem: null,
  }
}

function respondWith(items: ReviewQueueItem[]) {
  vi.mocked(reviewService.get).mockResolvedValue({
    data: { data: { today: '2026-09-22', horizon_hours: 12, items } },
  } as Awaited<ReturnType<typeof reviewService.get>>)
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

describe('reviewStore', () => {
  it('loads the queue and starts on the first step', async () => {
    respondWith([item(1), item(2)])
    const store = useReviewStore()

    await store.load()

    expect(store.status).toBe('ok')
    expect(store.total).toBe(2)
    expect(store.index).toBe(0)
    expect(store.current?.pattern.id).toBe(1)
    expect(store.remaining).toBe(2)
    expect(store.isFinished).toBe(false)
  })

  it('reports an empty queue as being up to date', async () => {
    respondWith([])
    const store = useReviewStore()

    await store.load()

    expect(store.isEmpty).toBe(true)
    expect(store.isFinished).toBe(false)
    expect(store.current).toBeNull()
  })

  it('keeps an error message when the queue cannot be loaded', async () => {
    vi.mocked(reviewService.get).mockRejectedValue(new Error('network down'))
    const store = useReviewStore()

    await store.load()

    expect(store.status).toBe('error')
    expect(store.error).not.toBe('')
    expect(store.items).toEqual([])
  })

  it('finishes the run once every step was advanced past', async () => {
    respondWith([item(1), item(2)])
    const store = useReviewStore()
    await store.load()

    store.advance()
    store.advance()

    expect(store.isFinished).toBe(true)
    expect(store.current).toBeNull()
    expect(store.remaining).toBe(0)
  })

  it('does not advance past the end of the queue', async () => {
    respondWith([item(1)])
    const store = useReviewStore()
    await store.load()

    store.advance()
    store.advance()

    expect(store.index).toBe(1)
  })

  it('counts a completed pattern but not a skipped one', async () => {
    respondWith([item(1), item(2)])
    const store = useReviewStore()
    await store.load()

    store.complete(1)
    store.skip()

    expect(store.completed).toEqual([1])
    expect(store.isFinished).toBe(true)
  })

  it('records a pattern only once', async () => {
    respondWith([item(1), item(1)])
    const store = useReviewStore()
    await store.load()

    store.complete(1)
    store.complete(1)

    expect(store.completed).toEqual([1])
  })
})
