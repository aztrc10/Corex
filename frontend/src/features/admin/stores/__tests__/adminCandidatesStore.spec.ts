import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/admin/services/adminCandidateService', () => ({
  list: vi.fn<AnyMockFn>(),
  approve: vi.fn<AnyMockFn>(),
  reject: vi.fn<AnyMockFn>(),
}))

import * as candidateService from '@/features/admin/services/adminCandidateService'
import { useAdminCandidatesStore } from '@/features/admin/stores/adminCandidatesStore'
import type { CandidateApprovalPayload, ProblemCandidate } from '@/features/admin/types/admin'

type AnyMock = Mock<AnyMockFn>

const list = candidateService.list as unknown as AnyMock
const approve = candidateService.approve as unknown as AnyMock
const reject = candidateService.reject as unknown as AnyMock

const candidate: ProblemCandidate = {
  id: 7,
  platform: 'codeforces',
  external_id: '1850A',
  url: 'https://codeforces.com/problemset/problem/1850/A',
  suggested_name: 'To My Critics',
  suggested_rating: null,
  reporters: 3,
  votes: [{ pattern: { id: 12, pattern_name: 'Greedy', slug: 'greedy', tier: 2 }, votes: 3 }],
  first_reported_at: '2026-09-20T18:04:00.000000Z',
  last_reported_at: '2026-09-27T21:40:00.000000Z',
}

const payload: CandidateApprovalPayload = {
  problem_name: 'To My Critics',
  pattern_ids: [12],
  difficulty: 'easy',
  rating: null,
  description: null,
}

function page(items: ProblemCandidate[], current = 1, last = current) {
  return {
    data: {
      data: items,
      meta: {
        current_page: current,
        last_page: last,
        per_page: 20,
        total: items.length,
        from: 1,
        to: items.length,
      },
    },
  }
}

describe('adminCandidatesStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('loads the inbox', async () => {
    list.mockResolvedValue(page([candidate]))
    const store = useAdminCandidatesStore()

    await store.load(1)

    expect(list).toHaveBeenCalledWith(1)
    expect(store.items).toEqual([candidate])
    expect(store.status).toBe('ok')
  })

  it('approves a candidate and reloads the inbox without it', async () => {
    list.mockResolvedValueOnce(page([candidate])).mockResolvedValueOnce(page([]))
    approve.mockResolvedValue({ data: { message: 'Candidato aprobado y agregado al catálogo.' } })
    const store = useAdminCandidatesStore()
    await store.load(1)

    expect(await store.approve(7, payload)).toBe('Candidato aprobado y agregado al catálogo.')
    expect(approve).toHaveBeenCalledWith(7, payload)
    expect(store.items).toEqual([])
  })

  it('keeps the field errors of a refused approval for the modal', async () => {
    approve.mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { problem_name: ['Ya existe un problema con ese título.'] } },
      },
    })
    const store = useAdminCandidatesStore()

    expect(await store.approve(7, payload)).toBe(false)
    expect(store.fieldErrors.problem_name).toEqual(['Ya existe un problema con ese título.'])
    expect(list).not.toHaveBeenCalled()
  })

  it('drops a candidate another admin reviewed first and says so', async () => {
    list.mockResolvedValue(page([]))
    reject.mockRejectedValue({
      response: {
        status: 409,
        data: {
          title: 'Candidato ya revisado',
          detail: 'Este candidato ya fue aprobado o rechazado.',
        },
      },
    })
    const store = useAdminCandidatesStore()

    expect(await store.reject(7)).toBe(false)
    expect(list).toHaveBeenCalledTimes(1)
    expect(store.error).toBe('Este candidato ya fue aprobado o rechazado.')
    expect(store.errorStatus).toBe(409)
  })

  it('goes back a page when the last candidate of a page leaves', async () => {
    list
      .mockResolvedValueOnce(page([candidate], 2))
      .mockResolvedValueOnce(page([], 2, 1))
      .mockResolvedValueOnce(page([{ ...candidate, id: 8 }], 1))
    reject.mockResolvedValue({ data: { message: 'Candidato rechazado.' } })
    const store = useAdminCandidatesStore()
    await store.load(2)

    await store.reject(7)

    expect(list).toHaveBeenLastCalledWith(1)
    expect(store.items.map((item) => item.id)).toEqual([8])
  })

  it('lands on the last page left when another admin emptied the current one', async () => {
    list.mockResolvedValueOnce(page([], 3, 2)).mockResolvedValueOnce(page([candidate], 2))
    const store = useAdminCandidatesStore()

    await store.load(3)

    expect(list).toHaveBeenLastCalledWith(2)
    expect(store.page).toBe(2)
    expect(store.isEmpty).toBe(false)
  })
})
