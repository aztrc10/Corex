import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/problems/services/problemService', () => ({
  lookup: vi.fn<AnyMockFn>(),
}))

import * as problemService from '@/features/problems/services/problemService'
import { useProblemLookupStore } from '@/features/problems/stores/problemLookupStore'

const lookupProblem = problemService.lookup as unknown as Mock<AnyMockFn>

const cses = {
  platform: 'cses',
  external_id: '1640',
  url: 'https://cses.fi/problemset/task/1640',
  suggested_name: 'CSES 1640',
  problem: null,
}

describe('problemLookupStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('keeps what a recognized link points to', async () => {
    lookupProblem.mockResolvedValue({ data: { data: cses } })
    const lookup = useProblemLookupStore()

    await lookup.run(' https://cses.fi/problemset/task/1640 ')

    expect(lookupProblem).toHaveBeenCalledWith('https://cses.fi/problemset/task/1640')
    expect(lookup.status).toBe('ok')
    expect(lookup.result).toEqual(cses)
  })

  it('shows why a link was refused', async () => {
    lookupProblem.mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { url: ['Solo se aceptan links de problemas.'] } },
      },
    })
    const lookup = useProblemLookupStore()

    await lookup.run('https://example.com/problem')

    expect(lookup.status).toBe('error')
    expect(lookup.error).toBe('Solo se aceptan links de problemas.')
    expect(lookup.result).toBeNull()
  })

  it('never lets a slow answer for an older link replace a newer one', async () => {
    let answerOld: (value: unknown) => void = () => {}
    lookupProblem
      .mockReturnValueOnce(new Promise((resolve) => (answerOld = resolve)))
      .mockResolvedValueOnce({ data: { data: cses } })
    const lookup = useProblemLookupStore()

    const older = lookup.run('https://codeforces.com/problemset/problem/1850/A')
    await lookup.run('https://cses.fi/problemset/task/1640')
    answerOld({ data: { data: { ...cses, external_id: 'stale' } } })
    await older

    expect(lookup.result?.external_id).toBe('1640')
  })

  it('drops an answer that arrives after the lookup was cleared', async () => {
    let answer: (value: unknown) => void = () => {}
    lookupProblem.mockReturnValueOnce(new Promise((resolve) => (answer = resolve)))
    const lookup = useProblemLookupStore()

    const pending = lookup.run('https://cses.fi/problemset/task/1640')
    lookup.clear()
    answer({ data: { data: cses } })
    await pending

    expect(lookup.result).toBeNull()
    expect(lookup.status).toBe('idle')
  })

  it('clears the answer when the link is emptied', async () => {
    lookupProblem.mockResolvedValue({ data: { data: cses } })
    const lookup = useProblemLookupStore()
    await lookup.run('https://cses.fi/problemset/task/1640')

    await lookup.run('   ')

    expect(lookup.result).toBeNull()
    expect(lookup.status).toBe('idle')
    expect(lookupProblem).toHaveBeenCalledTimes(1)
  })
})
