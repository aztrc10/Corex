import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/schedule/services/scheduleService', () => ({ get: vi.fn<AnyMockFn>() }))

import * as scheduleService from '@/features/schedule/services/scheduleService'
import { useScheduleStore } from '@/features/schedule/stores/scheduleStore'

const get = scheduleService.get as unknown as Mock<AnyMockFn>

const review = (id: number, due_date: string, is_overdue = false) => ({
  pattern: { id, pattern_name: `Pattern ${id}`, slug: `pattern-${id}`, tier: 1 },
  state: 'review',
  next_review_due: `${due_date}T16:00:00.000000Z`,
  due_date,
  retention: 0.9,
  is_overdue,
})

const response = (reviews: unknown[]) => ({ data: { data: { today: '2026-09-15', reviews } } })

describe('scheduleStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('loads the schedule and groups the reviews by day', async () => {
    get.mockResolvedValue(
      response([review(1, '2026-09-20'), review(2, '2026-09-20'), review(3, '2026-09-21')]),
    )
    const store = useScheduleStore()

    await store.load()

    expect(store.today).toBe('2026-09-15')
    expect(store.byDate.get('2026-09-20')?.map((item) => item.pattern.id)).toEqual([1, 2])
    expect(store.status).toBe('ok')
  })

  it('splits the reviews into overdue, today and the next seven days', async () => {
    get.mockResolvedValue(
      response([
        review(1, '2026-09-13', true),
        review(2, '2026-09-15', true),
        review(3, '2026-09-15'),
        review(4, '2026-09-16'),
        review(5, '2026-09-22'),
        review(6, '2026-09-23'),
      ]),
    )
    const store = useScheduleStore()

    await store.load()

    const ids = (reviews: { pattern: { id: number } }[]) => reviews.map((item) => item.pattern.id)
    expect(ids(store.overdue)).toEqual([1, 2])
    expect(ids(store.dueToday)).toEqual([3])
    expect(ids(store.nextWeek)).toEqual([4, 5])
  })

  it('flags an empty schedule', async () => {
    get.mockResolvedValue(response([]))
    const store = useScheduleStore()

    await store.load()

    expect(store.isEmpty).toBe(true)
  })

  it('keeps the error of a failed load', async () => {
    get.mockRejectedValue({ response: { status: 500, data: { detail: 'Falló.' } } })
    const store = useScheduleStore()

    await store.load()

    expect(store.status).toBe('error')
    expect(store.error).toBe('Falló.')
  })

  it('drops an older answer that arrives after the latest one', async () => {
    let answerFirst: (value: unknown) => void = () => {}
    get.mockImplementationOnce(() => new Promise((resolve) => (answerFirst = resolve)))
    get.mockResolvedValueOnce(response([review(2, '2026-09-20')]))
    const store = useScheduleStore()

    const first = store.load()
    await store.load()
    answerFirst(response([review(1, '2026-09-20')]))
    await first

    expect(store.reviews.map((item) => item.pattern.id)).toEqual([2])
  })
})
