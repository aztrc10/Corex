import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { RouterLinkStub, flushPromises, mount } from '@vue/test-utils'

import ProblemLinkLookup from '@/features/problems/components/ProblemLinkLookup.vue'
import * as problemService from '@/features/problems/services/problemService'

vi.mock('@/features/problems/services/problemService')

type LookupResponse = Awaited<ReturnType<typeof problemService.lookup>>

function mountLookup() {
  return mount(ProblemLinkLookup, { global: { stubs: { RouterLink: RouterLinkStub } } })
}

async function paste(wrapper: ReturnType<typeof mountLookup>, url: string) {
  await wrapper.find('#problem-lookup-url').setValue(url)
  await vi.advanceTimersByTimeAsync(400)
  await flushPromises()
}

describe('ProblemLinkLookup', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    vi.useFakeTimers()
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('leads to the detail of a problem that is already in the catalog', async () => {
    vi.mocked(problemService.lookup).mockResolvedValue({
      data: {
        data: {
          platform: 'leetcode',
          external_id: 'two-sum',
          url: 'https://leetcode.com/problems/two-sum/',
          suggested_name: 'Two Sum',
          problem: { id: 1, problem_name: 'Two Sum', slug: 'two-sum' },
        },
      },
    } as unknown as LookupResponse)
    const wrapper = mountLookup()

    await paste(wrapper, 'https://leetcode.com/problems/two-sum/description/')

    expect(wrapper.text()).toContain('Two Sum ya está en el catálogo.')
    expect(wrapper.getComponent(RouterLinkStub).props('to')).toEqual({
      name: 'problems.show',
      params: { problem: 'two-sum' },
    })
  })

  it('offers to report a problem outside the catalog with the rebuilt link, never the typed one', async () => {
    vi.mocked(problemService.lookup).mockResolvedValue({
      data: {
        data: {
          platform: 'codeforces',
          external_id: '1850A',
          url: 'https://codeforces.com/problemset/problem/1850/A',
          suggested_name: 'Codeforces 1850A',
          problem: null,
        },
      },
    } as unknown as LookupResponse)
    const wrapper = mountLookup()

    await paste(wrapper, 'codeforces.com/contest/1850/problem/a?locale=es')

    expect(wrapper.text()).toContain('no está en el catálogo')
    expect(wrapper.getComponent(RouterLinkStub).props('to')).toEqual({
      name: 'reports.create',
      query: { url: 'https://codeforces.com/problemset/problem/1850/A' },
    })
  })

  it('shows why a link was refused and offers nothing to follow', async () => {
    vi.mocked(problemService.lookup).mockRejectedValue({
      response: {
        status: 422,
        data: {
          errors: {
            url: ['Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
          },
        },
      },
    })
    const wrapper = mountLookup()

    await paste(wrapper, 'https://www.hackerrank.com/challenges/two-sum')

    expect(wrapper.text()).toContain('Solo se aceptan links de problemas de LeetCode')
    expect(wrapper.findAllComponents(RouterLinkStub)).toHaveLength(0)
  })

  it('drops the previous answer as soon as the link changes', async () => {
    vi.mocked(problemService.lookup).mockResolvedValue({
      data: {
        data: {
          platform: 'cses',
          external_id: '1640',
          url: 'https://cses.fi/problemset/task/1640',
          suggested_name: 'CSES 1640',
          problem: null,
        },
      },
    } as unknown as LookupResponse)
    const wrapper = mountLookup()
    await paste(wrapper, 'https://cses.fi/problemset/task/1640')
    expect(wrapper.findAllComponents(RouterLinkStub)).toHaveLength(1)

    await wrapper.find('#problem-lookup-url').setValue('https://cses.fi/problemset/task/16')

    expect(wrapper.findAllComponents(RouterLinkStub)).toHaveLength(0)
  })
})
