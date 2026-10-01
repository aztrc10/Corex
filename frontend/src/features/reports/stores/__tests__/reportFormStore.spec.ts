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
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
}))

import * as problemService from '@/features/problems/services/problemService'
import * as reportService from '@/features/reports/services/reportService'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import type { ReportPayload } from '@/features/reports/types/reports'
import type { PatternSummary } from 'types/memory'

const create = reportService.create as unknown as Mock<AnyMockFn>
const showProblem = problemService.show as unknown as Mock<AnyMockFn>

const payload: ReportPayload = {
  problem_id: 1,
  pattern_id: 1,
  result: 'solved',
  review_duration: 401_000,
}
const pattern: PatternSummary = {
  id: 1,
  pattern_name: 'HashMap / HashSet',
  slug: 'hashmap-hashset',
  tier: 1,
}

describe('reportFormStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('keeps the feedback of a recorded attempt', async () => {
    create.mockResolvedValue({
      data: {
        message: '¡Bien! Vas afianzando este patrón.',
        data: { state: 'review', stability: 12.4 },
        meta: {
          schedule_advanced: true,
          strength: 'growing',
          cooldown_active: false,
          cooldown_remaining_hours: null,
          retention_on_arrival: 0.91,
          next_review_due: '2026-09-20T09:00:00.000000Z',
        },
      },
    })
    const store = useReportFormStore()

    expect(await store.submit(payload, pattern)).toBe(true)
    expect(create).toHaveBeenCalledWith(payload)
    expect(store.feedback?.message).toBe('¡Bien! Vas afianzando este patrón.')
    expect(store.feedback?.meta.retention_on_arrival).toBe(0.91)
    expect(store.feedback?.pattern.pattern_name).toBe('HashMap / HashSet')
  })

  it('maps validation errors to their fields', async () => {
    create.mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { problem_id: ['El problema no pertenece a ese patrón.'] } },
      },
    })
    const store = useReportFormStore()

    expect(await store.submit(payload, pattern)).toBe(false)
    expect(store.fieldErrors.problem_id?.[0]).toBe('El problema no pertenece a ese patrón.')
    expect(store.feedback).toBeNull()
    expect(store.serviceUnavailable).toBe(false)
  })

  it('signals when the memory service is down', async () => {
    create.mockRejectedValue({
      response: {
        status: 503,
        data: { detail: 'No pudimos registrar tu reporte en este momento.' },
      },
    })
    const store = useReportFormStore()

    expect(await store.submit(payload, pattern)).toBe(false)
    expect(store.serviceUnavailable).toBe(true)
    expect(store.error).toBe('')
  })

  describe('preset problem', () => {
    it('loads the catalog problem the form opens with', async () => {
      const problem = { id: 1, problem_name: 'Two Sum', slug: 'two-sum', patterns: [pattern] }
      showProblem.mockResolvedValue({ data: { data: problem } })
      const store = useReportFormStore()

      await store.loadPresetProblem('two-sum')

      expect(showProblem).toHaveBeenCalledWith('two-sum')
      expect(store.presetProblem).toEqual(problem)
    })

    it('leaves the picker as usual when there is no problem or it no longer exists', async () => {
      showProblem.mockRejectedValue({ response: { status: 404, data: {} } })
      const store = useReportFormStore()

      await store.loadPresetProblem('')
      expect(showProblem).not.toHaveBeenCalled()

      await store.loadPresetProblem('gone')
      expect(store.presetProblem).toBeNull()
    })
  })
})
