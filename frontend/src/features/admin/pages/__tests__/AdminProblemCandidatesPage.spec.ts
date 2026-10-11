import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/admin/services/adminCandidateService', () => ({
  list: vi.fn<AnyMockFn>(),
  approve: vi.fn<AnyMockFn>(),
  reject: vi.fn<AnyMockFn>(),
}))
vi.mock('@/features/admin/services/adminPatternService', () => ({
  list: vi.fn<AnyMockFn>().mockResolvedValue({ data: { data: [] } }),
}))

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import * as candidateService from '@/features/admin/services/adminCandidateService'
import AdminProblemCandidatesPage from '@/features/admin/pages/AdminProblemCandidatesPage.vue'
import type { ProblemCandidate } from '@/features/admin/types/admin'

type AnyMock = Mock<AnyMockFn>

const list = candidateService.list as unknown as AnyMock
const approve = candidateService.approve as unknown as AnyMock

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

function page(items: ProblemCandidate[]) {
  return {
    data: {
      data: items,
      meta: { current_page: 1, last_page: 1, per_page: 20, total: items.length, from: 1, to: 1 },
    },
  }
}

describe('AdminProblemCandidatesPage', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('closes the approval and says so when another admin reviewed the candidate first', async () => {
    list.mockResolvedValueOnce(page([candidate])).mockResolvedValueOnce(page([]))
    approve.mockRejectedValue({
      response: {
        status: 409,
        data: {
          title: 'Candidato ya revisado',
          detail: 'Este candidato ya fue aprobado o rechazado.',
        },
      },
    })
    const wrapper = mount(AdminProblemCandidatesPage, {
      global: { stubs: { teleport: true, RouterLink: true } },
    })
    await flushPromises()

    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Aprobar')!
      .trigger('click')
    expect(wrapper.text()).toContain('Aprobar candidato')

    await wrapper.find('#candidate-form').trigger('submit')
    await flushPromises()

    expect(approve).toHaveBeenCalledWith(7, expect.objectContaining({ pattern_ids: [12] }))
    expect(list).toHaveBeenCalledTimes(2)
    expect(wrapper.text()).not.toContain('Aprobar candidato')
    expect(wrapper.text()).toContain('Este candidato ya fue aprobado o rechazado.')
  })

  it('shows an approval error once, in the modal, and drops it when the modal closes', async () => {
    list.mockResolvedValue(page([candidate]))
    approve.mockRejectedValue({
      response: { status: 500, data: { title: 'Error del servidor', detail: 'Algo falló.' } },
    })
    const wrapper = mount(AdminProblemCandidatesPage, {
      global: { stubs: { teleport: true, RouterLink: true } },
    })
    await flushPromises()
    const alertsSaying = (message: string) =>
      wrapper
        .findAllComponents(AlertMessage)
        .filter((alert) => alert.props('message') === message)

    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Aprobar')!
      .trigger('click')
    await wrapper.find('#candidate-form').trigger('submit')
    await flushPromises()

    expect(alertsSaying('Algo falló.')).toHaveLength(1)

    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Cancelar')!
      .trigger('click')

    expect(alertsSaying('Algo falló.')).toHaveLength(0)
  })
})
