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

  it('loads the schedule', async () => {
    get.mockResolvedValue(
      response([review(1, '2026-09-20'), review(2, '2026-09-20'), review(3, '2026-09-21')]),
    )
    const store = useScheduleStore()

    await store.load()

    expect(store.today).toBe('2026-09-15')
    expect(store.reviews.map((item) => item.pattern.id)).toEqual([1, 2, 3])
    expect(store.status).toBe('ok')
  })

  it('flags an empty schedule', async () => {
    get.mockResolvedValue(response([]))
    const store = useScheduleStore()

    await store.load()

    expect(store.isEmpty).toBe(true)
  })

  it('stays empty while a reload of an empty schedule is in flight', async () => {
    get.mockResolvedValueOnce(response([]))
    get.mockReturnValueOnce(new Promise(() => {}))
    const store = useScheduleStore()

    await store.load()
    void store.load()

    expect(store.status).toBe('loading')
    expect(store.isEmpty).toBe(true)
  })

  it('is not empty before the first answer', () => {
    get.mockReturnValue(new Promise(() => {}))
    const store = useScheduleStore()

    void store.load()

    expect(store.isEmpty).toBe(false)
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
